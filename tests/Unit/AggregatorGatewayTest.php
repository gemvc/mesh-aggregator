<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Unit;

use Gemvc\Mesh\Aggregator\Gateway\GatewayErrorKind;
use Gemvc\Mesh\Aggregator\Ingress\IncomingPathParser;
use Gemvc\Mesh\Aggregator\Ingress\IngressAllowlist;
use Gemvc\Mesh\Aggregator\Ingress\IngressAuth;
use Gemvc\Mesh\Aggregator\Ingress\IngressExposure;
use Gemvc\Mesh\Aggregator\Routing\SelfDestinationGuard;
use Gemvc\Mesh\Aggregator\Tests\Support\FakeDownstreamInvoker;
use Gemvc\Mesh\Aggregator\Tests\Support\GatewayFactory;
use Gemvc\Mesh\Aggregator\Tests\Support\JwtTokens;
use Gemvc\Mesh\Aggregator\Tests\Support\Requests;
use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;
use Gemvc\Mesh\Contracts\Exception\NoSuitableInstanceException;
use Gemvc\Mesh\Contracts\Exception\TransportException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Contracts\Transport\InvocationResponse;
use PHPUnit\Framework\TestCase;

final class AggregatorGatewayTest extends TestCase
{
    public function testPublicDestinationIsForwardedWithoutDelegation(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/publicPing', 'abc', [], 'application/octet-stream'));
        self::assertSame(200, $response->status);
        self::assertFalse($response->isGatewayError());
        self::assertFalse($invoker->delegated);
        self::assertSame(['Inventory/publicPing'], $invoker->reachedOperations);
        self::assertNotNull($invoker->lastRequest);
        self::assertSame('abc', $invoker->lastRequest->payload->bytes);
        self::assertNull($invoker->lastRequest->subject);
    }

    public function testStrictJwtDelegatesUserOperation(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $token = JwtTokens::access();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/userOnly',
            '{}',
            [['Authorization', 'Bearer ' . $token]],
        ));
        self::assertSame(200, $response->status);
        self::assertTrue($invoker->delegated);
        self::assertNotNull($invoker->lastDelegation);
        self::assertSame('42', $invoker->lastDelegation->user->userId);
        self::assertSame(['inventory.user-only'], $invoker->lastDelegation->requestedPermissions);
        self::assertSame('acme', $invoker->lastDelegation->tenant);
        self::assertNotNull($invoker->lastRequest);
        self::assertSame([], $invoker->lastRequest->headers->entries);
    }

    public function testMissingTokenNeverReachesDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/userOnly'));
        self::assertSame(401, $response->status);
        self::assertSame(GatewayErrorKind::InvalidAuthentication, $response->gatewayError);
        self::assertSame(0, $invoker->invocations);
    }

    public function testWrongAudienceNeverReachesDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $token = JwtTokens::encode(['aud' => 'other-audience']);
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/userOnly',
            '{}',
            [['Authorization', 'Bearer ' . $token]],
        ));
        self::assertSame(401, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testMissingAudienceNeverReachesDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $now = time();
        $token = \Firebase\JWT\JWT::encode([
            'token_id' => 'n1',
            'user_id' => 42,
            'company_id' => 7,
            'iss' => JwtTokens::ISSUER,
            'iat' => $now,
            'exp' => $now + 300,
            'type' => 'access',
            'role' => 'clerk',
            'branch_id' => 3,
        ], JwtTokens::SECRET, 'HS256');
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/userOnly',
            '{}',
            [['Authorization', 'Bearer ' . $token]],
        ));
        self::assertSame(401, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testRefreshTokenNeverReachesDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/userOnly',
            '{}',
            [['Authorization', 'Bearer ' . JwtTokens::refresh()]],
        ));
        self::assertSame(401, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testInsufficientPermissionsNeverReachDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $token = JwtTokens::access(42, 'guest');
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/userOnly',
            '{}',
            [['Authorization', 'Bearer ' . $token]],
        ));
        self::assertSame(403, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testUnexposedInternalOperationIsDenied(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/checkStock'));
        self::assertSame(404, $response->status);
        self::assertSame(GatewayErrorKind::UnexposedOperation, $response->gatewayError);
        self::assertSame(0, $invoker->invocations);
    }

    public function testUnauthorizedHttpMethodIsDenied(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $request = Requests::post('/inventory/Inventory/publicPing');
        $get = new \Gemvc\Mesh\Aggregator\Ingress\ExternalRequest(
            'GET',
            '/inventory/Inventory/publicPing',
            $request->headers,
            [],
            $request->payload,
        );
        $response = GatewayFactory::gateway($invoker)->handle($get);
        self::assertSame(404, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testPathTraversalNeverReachesDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/../sales/Inventory/echo'));
        self::assertSame(404, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testNativeGemvcPathIsNotAggregator(): void
    {
        self::assertTrue(IncomingPathParser::isNativeGemvcPath('/api/Sales/health'));
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/api/Sales/health'));
        self::assertSame(404, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testForgedIdentityHeadersNeverReachDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/userOnly',
            '{}',
            [['X-User-Id', '42']],
        ));
        self::assertSame(401, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testMeshSecurityHeaderInjectionNeverReachesDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/publicPing',
            'x',
            [['X-Gemvc-Workload-Token', 'forged'], ['Content-Type', 'text/plain']],
            'text/plain',
        ));
        self::assertSame(401, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testDelegationHeaderInjectionNeverReachesDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/publicPing',
            'x',
            [['X-Gemvc-User-Delegation', 'forged.jws']],
        ));
        self::assertSame(401, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testUserOnlyDestinationCannotBePublicIngress(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $list = new IngressAllowlist();
        $list->expose(new IngressExposure(
            new LogicalRoute(new ServiceId('inventory'), 'Inventory', 'userOnly', HttpMethod::Post),
            IngressAuth::Public,
            [],
            1024,
            5.0,
        ));
        $response = GatewayFactory::gateway($invoker, null, $list)->handle(Requests::post('/inventory/Inventory/userOnly'));
        self::assertSame(403, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testAllowlistedWorkloadOnlyIsNotPublicIngress(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $list = new IngressAllowlist();
        $list->expose(new IngressExposure(
            new LogicalRoute(new ServiceId('inventory'), 'Inventory', 'echo', HttpMethod::Post),
            IngressAuth::Public,
            [],
            1024,
            5.0,
        ));
        $response = GatewayFactory::gateway($invoker, null, $list)->handle(Requests::post('/inventory/Inventory/echo', 'x', [], 'text/plain'));
        self::assertSame(403, $response->status);
        self::assertSame(0, $invoker->invocations);
        self::assertSame([], $invoker->reachedOperations);
    }

    public function testToonPlainTextAndXmlPayloadsPreserveMediaType(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $gateway = GatewayFactory::gateway($invoker);
        $gateway->handle(Requests::post('/inventory/Inventory/publicPing', 'id: 1', [], 'text/plain'));
        self::assertNotNull($invoker->lastRequest);
        self::assertSame('text/plain', $invoker->lastRequest->payload->mediaType);
        $gateway->handle(Requests::post('/inventory/Inventory/publicPing', '<ping/>', [], 'application/xml'));
        self::assertNotNull($invoker->lastRequest);
        self::assertSame('application/xml', $invoker->lastRequest->payload->mediaType);
        self::assertSame('<ping/>', $invoker->lastRequest->payload->bytes);
    }

    public function testResponseSanitizerStripsInternalAuthHeaders(): void
    {
        $invoker = new FakeDownstreamInvoker(new InvocationResponse(
            200,
            new HeaderMap([
                ['X-Gemvc-Workload-Token', 'secret'],
                ['X-Powered-By', 'php'],
                ['Content-Language', 'en'],
            ]),
            new ApplicationPayload('ok', 'text/plain'),
        ));
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/publicPing', 'x', [], 'text/plain'));
        $names = array_map(static fn (array $row): string => strtolower($row[0]), $response->headers->entries);
        self::assertNotContains('x-gemvc-workload-token', $names);
        self::assertNotContains('x-powered-by', $names);
        self::assertContains('content-language', $names);
    }

    public function testRoutingLoopIsRejected(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $loops = new SelfDestinationGuard(['inventory-01'], ['https://inventory.mesh.test']);
        $response = GatewayFactory::gateway($invoker, $loops)->handle(Requests::post('/inventory/Inventory/publicPing'));
        self::assertSame(502, $response->status);
        self::assertSame(GatewayErrorKind::RoutingLoop, $response->gatewayError);
        self::assertSame(0, $invoker->invocations);
    }

    public function testOversizedRequestNeverReachesDestination(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $body = str_repeat('a', 70000);
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/publicPing', $body, [], 'application/octet-stream'));
        self::assertSame(413, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testBinaryPayloadIsNotReencoded(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $bytes = "\x00\x01\xff";
        GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/publicPing', $bytes, [], 'application/octet-stream'));
        self::assertNotNull($invoker->lastRequest);
        self::assertSame($bytes, $invoker->lastRequest->payload->bytes);
        self::assertSame('application/octet-stream', $invoker->lastRequest->payload->mediaType);
    }

    public function testDownstreamApplicationErrorIsPreserved(): void
    {
        $invoker = new FakeDownstreamInvoker(new InvocationResponse(
            422,
            new HeaderMap([]),
            new ApplicationPayload('{"error":"app"}', 'application/json'),
        ));
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/errorDemo', '{}'));
        self::assertSame(422, $response->status);
        self::assertFalse($response->isGatewayError());
        self::assertSame('{"error":"app"}', $response->payload->bytes);
    }

    public function testInvalidDownstreamAuthenticationIsGatewayError(): void
    {
        $invoker = new FakeDownstreamInvoker(throw: new AuthenticationFailed('HTTP response authentication failed.'));
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/publicPing', 'x', [], 'text/plain'));
        self::assertSame(502, $response->status);
        self::assertSame(GatewayErrorKind::InvalidAuthenticatedResponse, $response->gatewayError);
    }

    public function testNoEligibleDestinationIsGatewayError(): void
    {
        $invoker = new FakeDownstreamInvoker(throw: new NoSuitableInstanceException('none'));
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/publicPing', 'x', [], 'text/plain'));
        self::assertSame(503, $response->status);
    }

    public function testTransportTimeoutIsGatewayError(): void
    {
        $invoker = new FakeDownstreamInvoker(throw: new TransportException('connection timeout'));
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/inventory/Inventory/publicPing', 'x', [], 'text/plain'));
        self::assertSame(504, $response->status);
        self::assertSame(GatewayErrorKind::DownstreamTimeout, $response->gatewayError);
    }

    public function testIndependentAllowlistsDoNotShareExposure(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $empty = new IngressAllowlist();
        $response = GatewayFactory::gateway($invoker, null, $empty)->handle(Requests::post('/inventory/Inventory/publicPing', 'x', [], 'text/plain'));
        self::assertSame(404, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testCrossTenantIsRejected(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $token = JwtTokens::encode(['company_id' => 99]);
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post(
            '/inventory/Inventory/userOnly',
            '{}',
            [['Authorization', 'Bearer ' . $token]],
        ));
        self::assertSame(401, $response->status);
        self::assertSame(0, $invoker->invocations);
    }

    public function testQueryIsPreservedWithoutCallerUrl(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $request = new \Gemvc\Mesh\Aggregator\Ingress\ExternalRequest(
            'POST',
            '/inventory/Inventory/publicPing',
            new HeaderMap([]),
            ['page' => '2'],
            new ApplicationPayload('x', 'text/plain'),
            '203.0.113.9',
        );
        GatewayFactory::gateway($invoker)->handle($request);
        self::assertNotNull($invoker->lastRequest);
        self::assertSame(['page' => '2'], $invoker->lastRequest->query);
        self::assertSame('inventory', $invoker->lastRequest->route->serviceId->value);
    }

}
