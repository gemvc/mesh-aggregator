<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Unit;

use Gemvc\Mesh\Aggregator\Tests\Support\FakeDownstreamInvoker;
use Gemvc\Mesh\Aggregator\Tests\Support\GatewayFactory;
use Gemvc\Mesh\Aggregator\Tests\Support\Requests;
use PHPUnit\Framework\TestCase;

final class GatewayTimingTest extends TestCase
{
    public function testRoutingOverheadIsRecordedSeparatelyFromInvoke(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $gateway = GatewayFactory::gateway($invoker);
        $gateway->handle(Requests::post('/inventory/Inventory/publicPing', 'x', [], 'text/plain'));
        $timings = $gateway->lastTimings();
        self::assertNotNull($timings);
        self::assertGreaterThanOrEqual(0.0, $timings->parseMs);
        self::assertGreaterThanOrEqual(0.0, $timings->authMs);
        self::assertGreaterThanOrEqual(0.0, $timings->routeMs);
        self::assertGreaterThanOrEqual(0.0, $timings->invokeMs);
        $sum = $timings->parseMs + $timings->authMs + $timings->routeMs + $timings->invokeMs;
        self::assertGreaterThanOrEqual($sum, $timings->totalMs + 1.0);
    }
}
