<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Routing;

use Gemvc\Mesh\Aggregator\Ingress\IngressAllowlist;
use Gemvc\Mesh\Aggregator\Ingress\IngressAuth;
use Gemvc\Mesh\Contracts\Discovery\ResolveQuery;
use Gemvc\Mesh\Contracts\Exception\AuthorizationDenied;
use Gemvc\Mesh\Contracts\Exception\RouteNotRegisteredException;
use Gemvc\Mesh\Contracts\Manifest\TransportKind;
use Gemvc\Mesh\Contracts\Node\NodeCapability;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Contracts\Routing\RouteResolver;
use Gemvc\Mesh\Contracts\Routing\RoutingDecision;
use Gemvc\Mesh\Contracts\Security\AuthRequirement;
use Gemvc\Mesh\Contracts\Security\DelegatedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;
use Gemvc\Mesh\Http\Routing\LogicalRouteResolver;
use Gemvc\Mesh\Identity\Clock\InstantClock;

/**
 * Allowlist then local {@see LogicalRouteResolver}. Caller URLs are never consulted.
 */
final readonly class AggregatorRouteResolver implements RouteResolver
{
    public function __construct(
        private IngressAllowlist $allowlist,
        private LogicalRouteResolver $resolver,
        private string $contractVersion,
        private InstantClock $clock,
        private SelfDestinationGuard $loops,
    ) {
    }

    public function resolve(
        LogicalRoute $route,
        VerifiedUserContext|VerifiedWorkloadContext|DelegatedUserContext|null $subject,
    ): RoutingDecision {
        $exposure = $this->allowlist->require($route);
        if ($exposure->auth === IngressAuth::User && $subject === null) {
            throw new AuthorizationDenied('Authenticated ingress requires a verified user.');
        }
        if ($exposure->auth === IngressAuth::Public && $subject instanceof VerifiedUserContext) {
            throw new AuthorizationDenied('Public ingress does not accept a user subject.');
        }
        $query = new ResolveQuery(
            $route->serviceId,
            $this->contractVersion,
            TransportKind::Http,
            NodeCapability::SynchronousCommunication,
            $this->clock->now(),
        );
        $target = $this->resolver->resolveRoute($query, $route);
        $this->loops->assertNotSelf($target);
        $requirement = $target->endpoint->operation->policy->requirement;
        if ($exposure->auth === IngressAuth::Public && !self::allowsPublicIngress($requirement)) {
            throw new AuthorizationDenied('User-only destinations cannot be exposed as public ingress.');
        }
        if ($exposure->auth === IngressAuth::User && !self::allowsUserIngress($requirement)) {
            throw new AuthorizationDenied('Workload-only destinations cannot be exposed as user ingress.');
        }
        if ($target->endpoint->operation->apiService !== $route->apiService
            || $target->endpoint->operation->apiMethod !== $route->apiMethod) {
            throw new RouteNotRegisteredException('Resolved endpoint does not match the logical route.');
        }

        return new RoutingDecision($target);
    }

    private static function allowsPublicIngress(AuthRequirement $requirement): bool
    {
        return $requirement === AuthRequirement::Public || $requirement === AuthRequirement::Workload;
    }

    private static function allowsUserIngress(AuthRequirement $requirement): bool
    {
        return $requirement === AuthRequirement::User || $requirement === AuthRequirement::UserAndWorkload;
    }
}
