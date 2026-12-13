<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Support;

use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use Gemvc\Mesh\Identity\Clock\InstantClock;

final class FixedClock implements InstantClock
{
    public function __construct(private UtcTimestamp $now)
    {
    }

    public function now(): UtcTimestamp
    {
        return $this->now;
    }
}
