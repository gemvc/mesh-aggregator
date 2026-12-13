<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Gateway;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

final readonly class GatewayLimits
{
    public function __construct(
        public int $defaultMaxBodyBytes = 1048576,
        public float $defaultTimeoutSeconds = 10.0,
    ) {
        if ($defaultMaxBodyBytes < 1 || $defaultMaxBodyBytes > 1048576) {
            throw new InvalidContractException('Default body limit must be 1 to 1048576 bytes.');
        }
        if (!is_finite($defaultTimeoutSeconds) || $defaultTimeoutSeconds <= 0 || $defaultTimeoutSeconds > 120) {
            throw new InvalidContractException('Default timeout must be greater than 0 and at most 120 seconds.');
        }
    }
}
