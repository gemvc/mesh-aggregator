<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Gateway;

final readonly class GatewayTimings
{
    public function __construct(
        public float $parseMs,
        public float $authMs,
        public float $routeMs,
        public float $invokeMs,
        public float $totalMs,
    ) {
    }
}
