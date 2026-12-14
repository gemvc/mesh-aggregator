<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Unit;

use Gemvc\Mesh\Aggregator\Http\AggregatorHttpKernel;
use Gemvc\Mesh\Aggregator\Tests\Support\FakeDownstreamInvoker;
use Gemvc\Mesh\Aggregator\Tests\Support\GatewayFactory;
use PHPUnit\Framework\TestCase;

final class AggregatorHttpKernelTest extends TestCase
{
    public function testGemvcRewriteQueryIsNotForwarded(): void
    {
        $invoker = new FakeDownstreamInvoker();
        $kernel = new AggregatorHttpKernel(GatewayFactory::gateway($invoker));
        $kernel->handleRaw(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/inventory/Inventory/publicPing'],
            ['_gemvc_url_path' => 'inventory/Inventory/publicPing', 'page' => '2'],
            [['Content-Type', 'text/plain']],
            'x',
        );
        self::assertNotNull($invoker->lastRequest);
        self::assertSame(['page' => '2'], $invoker->lastRequest->query);
        self::assertArrayNotHasKey('_gemvc_url_path', $invoker->lastRequest->query);
    }
}
