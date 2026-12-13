<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Gateway;

use Gemvc\Mesh\Aggregator\Auth\IngressUserGate;
use Gemvc\Mesh\Aggregator\Ingress\BearerExtractor;
use Gemvc\Mesh\Aggregator\Ingress\ExternalRequest;
use Gemvc\Mesh\Aggregator\Ingress\ExternalResponse;
use Gemvc\Mesh\Aggregator\Ingress\ForbiddenHeaderPolicy;
use Gemvc\Mesh\Aggregator\Ingress\IncomingPathParser;
use Gemvc\Mesh\Aggregator\Ingress\IngressAllowlist;
use Gemvc\Mesh\Aggregator\Ingress\IngressAuth;
use Gemvc\Mesh\Aggregator\Invoke\DownstreamInvoker;
use Gemvc\Mesh\Aggregator\Routing\AggregatorRouteResolver;
use Gemvc\Mesh\Contracts\Delegation\RolePermissionMap;
use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;
use Gemvc\Mesh\Contracts\Exception\AuthorizationDenied;
use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Exception\MembershipRejected;
use Gemvc\Mesh\Contracts\Exception\NoSuitableInstanceException;
use Gemvc\Mesh\Contracts\Exception\ReplayRejectedException;
use Gemvc\Mesh\Contracts\Exception\RouteNotRegisteredException;
use Gemvc\Mesh\Contracts\Exception\TransportException;
use Gemvc\Mesh\Contracts\Observability\TraceContext;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Contracts\Transport\InvocationRequest;
use Gemvc\Mesh\Http\Delegation\UserDelegationCall;

final class AggregatorGateway
{
    private ?GatewayTimings $lastTimings = null;

    public function __construct(
        private readonly IngressAllowlist $allowlist,
        private readonly AggregatorRouteResolver $routes,
        private readonly DownstreamInvoker $invoker,
        private readonly ?IngressUserGate $users,
        private readonly ?RolePermissionMap $rolePermissions,
        private readonly GatewayLimits $limits = new GatewayLimits(),
    ) {
    }

    public function handle(ExternalRequest $request, ?TraceContext $trace = null): ExternalResponse
    {
        $started = hrtime(true);
        $parseMs = 0.0;
        $authMs = 0.0;
        $routeMs = 0.0;
        $invokeMs = 0.0;
        try {
            ForbiddenHeaderPolicy::assertExternal($request->headers->entries);
            $mark = hrtime(true);
            $route = IncomingPathParser::parse($request->method, $request->path);
            $exposure = $this->allowlist->require($route);
            $parseMs = self::ms($mark);
            if ($request->payload->size() > $exposure->maxBodyBytes
                || $request->payload->size() > $this->limits->defaultMaxBodyBytes) {
                return $this->finish(
                    self::error(GatewayErrorKind::OversizedRequest, 413, 'Request body exceeds the configured limit.'),
                    $started,
                    $parseMs,
                    $authMs,
                    $routeMs,
                    $invokeMs,
                );
            }
            $mark = hrtime(true);
            $session = null;
            if ($exposure->auth === IngressAuth::User) {
                if (!$this->users instanceof IngressUserGate || !$this->rolePermissions instanceof RolePermissionMap) {
                    throw new AuthorizationDenied('Authenticated ingress is not configured.');
                }
                $session = $this->users->authenticate(BearerExtractor::from($request));
                $granted = $this->rolePermissions->intersectWithUser($session->user, $exposure->permissions);
                if ($granted !== $exposure->permissions) {
                    throw new AuthorizationDenied('User does not have the required ingress permissions.');
                }
                if ($exposure->requiredTenant !== null && $session->tenant !== $exposure->requiredTenant) {
                    throw new AuthorizationDenied('User tenant is not authorized for this operation.');
                }
            }
            $authMs = self::ms($mark);
            $mark = hrtime(true);
            $this->routes->resolve($route, $session?->user);
            $routeMs = self::ms($mark);
            $invocation = self::invocation($route, $request, $exposure->timeoutSeconds, $trace);
            $mark = hrtime(true);
            try {
                if ($session !== null) {
                    $response = $this->invoker->invokeDelegated(
                        $invocation,
                        new UserDelegationCall(
                            $session->user,
                            $session->sourceExpiresAt,
                            $exposure->permissions,
                            $session->tenant,
                        ),
                    );
                } else {
                    $response = $this->invoker->invoke($invocation);
                }
            } catch (AuthenticationFailed) {
                $invokeMs = self::ms($mark);

                return $this->finish(
                    self::error(
                        GatewayErrorKind::InvalidAuthenticatedResponse,
                        502,
                        'Downstream response is not authenticated.',
                    ),
                    $started,
                    $parseMs,
                    $authMs,
                    $routeMs,
                    $invokeMs,
                );
            }
            $invokeMs = self::ms($mark);

            return $this->finish(
                ExternalResponseSanitizer::fromInvocation($response),
                $started,
                $parseMs,
                $authMs,
                $routeMs,
                $invokeMs,
            );
        } catch (\Throwable $exception) {
            return $this->finish(
                $this->mapException($exception),
                $started,
                $parseMs,
                $authMs,
                $routeMs,
                $invokeMs,
            );
        }
    }

    public function lastTimings(): ?GatewayTimings
    {
        return $this->lastTimings;
    }

    private function finish(
        ExternalResponse $response,
        int $started,
        float $parseMs,
        float $authMs,
        float $routeMs,
        float $invokeMs,
    ): ExternalResponse {
        $this->lastTimings = new GatewayTimings(
            $parseMs,
            $authMs,
            $routeMs,
            $invokeMs,
            (hrtime(true) - $started) / 1e6,
        );

        return $response;
    }

    private function mapException(\Throwable $exception): ExternalResponse
    {
        if ($exception instanceof AuthenticationFailed || $exception instanceof ReplayRejectedException) {
            return self::error(GatewayErrorKind::InvalidAuthentication, 401, 'External authentication failed.');
        }
        if ($exception instanceof AuthorizationDenied) {
            $message = $exception->getMessage();
            if (str_contains($message, 'own instance') || str_contains($message, 'own URL')) {
                return self::error(GatewayErrorKind::RoutingLoop, 502, 'Routing loop rejected.');
            }

            return self::error(GatewayErrorKind::InsufficientPermissions, 403, 'Request is not authorized.');
        }
        if ($exception instanceof RouteNotRegisteredException) {
            return self::error(GatewayErrorKind::UnexposedOperation, 404, 'Operation is not available.');
        }
        if ($exception instanceof NoSuitableInstanceException) {
            return self::error(GatewayErrorKind::NoEligibleDestination, 503, 'No eligible destination is available.');
        }
        if ($exception instanceof MembershipRejected) {
            return self::error(GatewayErrorKind::RevokedOrUntrustedDestination, 503, 'Destination is not trusted.');
        }
        if ($exception instanceof TransportException) {
            if (stripos($exception->getMessage(), 'timeout') !== false) {
                return self::error(GatewayErrorKind::DownstreamTimeout, 504, 'Downstream timed out.');
            }

            return self::error(GatewayErrorKind::TransportFailure, 502, 'Downstream transport failed.');
        }
        if ($exception instanceof InvalidContractException) {
            return self::error(GatewayErrorKind::InvalidRequest, 400, 'Request is not acceptable.');
        }

        return self::error(GatewayErrorKind::TransportFailure, 502, 'Request could not be completed.');
    }

    private static function error(GatewayErrorKind $kind, int $status, string $message): ExternalResponse
    {
        $body = json_encode(
            ['error' => $kind->value, 'message' => $message],
            JSON_THROW_ON_ERROR,
        );

        return new ExternalResponse(
            $status,
            new HeaderMap([]),
            new ApplicationPayload($body, 'application/json'),
            $kind,
        );
    }

    private static function invocation(
        LogicalRoute $route,
        ExternalRequest $request,
        float $timeout,
        ?TraceContext $trace,
    ): InvocationRequest {
        return new InvocationRequest(
            $route,
            new HeaderMap([]),
            $request->query,
            $request->payload,
            $timeout,
            null,
            $trace,
        );
    }

    private static function ms(int $mark): float
    {
        return (hrtime(true) - $mark) / 1e6;
    }
}
