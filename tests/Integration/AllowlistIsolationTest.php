<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Integration;

use Gemvc\Mesh\Aggregator\Tests\Support\FakeDownstreamInvoker;
use Gemvc\Mesh\Aggregator\Tests\Support\GatewayFactory;
use Gemvc\Mesh\Aggregator\Tests\Support\JwtTokens;
use Gemvc\Mesh\Aggregator\Tests\Support\Requests;
use PHPUnit\Framework\TestCase;

final class AllowlistIsolationTest extends TestCase
{
    public function testTwoAggregatorsDoNotShareAllowlists(): void
    {
        $first = new FakeDownstreamInvoker();
        $second = new FakeDownstreamInvoker();
        $a = GatewayFactory::gateway($first);
        $b = GatewayFactory::gateway($second, null, new \Gemvc\Mesh\Aggregator\Ingress\IngressAllowlist());
        $ok = $a->handle(Requests::post('/inventory/Inventory/echo', 'x', [], 'text/plain'));
        $denied = $b->handle(Requests::post('/inventory/Inventory/echo', 'x', [], 'text/plain'));
        self::assertSame(200, $ok->status);
        self::assertSame(404, $denied->status);
        self::assertSame(1, $first->invocations);
        self::assertSame(0, $second->invocations);
    }

    public function testCoHostedNativeRouteDoesNotUseAggregatorInvoker(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $response = GatewayFactory::gateway($invoker)->handle(Requests::post('/api/Sales/createOrder'));
        self::assertSame(404, $response->status);
        self::assertSame(0, $invoker->invocations);
        self::assertTrue(\Gemvc\Mesh\Aggregator\Adapter\Gemvc\GemvcRouteBoundary::shouldUseNativeGemvc('/api/Sales/createOrder'));
    }

    public function testStrictJwtAndPublicCanShareOneProcess(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $gw = GatewayFactory::gateway($invoker);
        $public = $gw->handle(Requests::post('/inventory/Inventory/echo', 'x', [], 'text/plain'));
        $user = $gw->handle(Requests::post(
            '/inventory/Inventory/userOnly',
            '{}',
            [['Authorization', 'Bearer ' . JwtTokens::access()]],
        ));
        self::assertSame(200, $public->status);
        self::assertSame(200, $user->status);
        self::assertSame(2, $invoker->invocations);
    }
}
