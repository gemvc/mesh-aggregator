<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Unit;

use Gemvc\Mesh\Aggregator\Adapter\Gemvc\GemvcRouteBoundary;
use Gemvc\Mesh\Aggregator\Ingress\IncomingPathParser;
use Gemvc\Mesh\Contracts\Exception\RouteNotRegisteredException;
use PHPUnit\Framework\TestCase;

final class IncomingPathParserTest extends TestCase
{
    public function testCanonicalThreeSegmentRoute(): void
    {
        $route = IncomingPathParser::parse('POST', '/payment/Invoice/pay');
        self::assertSame('payment', $route->serviceId->value);
        self::assertSame('Invoice', $route->apiService);
        self::assertSame('pay', $route->apiMethod);
    }

    public function testRejectsAmbiguousExtraSegments(): void
    {
        $this->expectException(RouteNotRegisteredException::class);
        IncomingPathParser::parse('POST', '/payment/Invoice/pay/extra');
    }

    public function testRejectsEncodedTraversal(): void
    {
        $this->expectException(RouteNotRegisteredException::class);
        IncomingPathParser::parse('POST', '/inventory/%2e%2e/sales/echo');
    }

    public function testGemvcCollisionIsDeterministic(): void
    {
        self::assertTrue(GemvcRouteBoundary::shouldUseNativeGemvc('/api/Sales/createOrder'));
        $this->expectException(RouteNotRegisteredException::class);
        IncomingPathParser::parse('POST', '/api/Sales/createOrder');
    }
}
