<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Routing;

use Gemvc\Mesh\Contracts\Discovery\ResolvedTarget;
use Gemvc\Mesh\Contracts\Exception\AuthorizationDenied;
use Gemvc\Mesh\Contracts\Identity\InstanceId;

/**
 * Prevents the Aggregator from forwarding to itself (routing loops).
 */
final readonly class SelfDestinationGuard
{
    /**
     * @param list<string> $selfInstanceIds
     * @param list<string> $selfBaseUrls
     */
    public function __construct(
        private array $selfInstanceIds = [],
        private array $selfBaseUrls = [],
    ) {
    }

    public function assertNotSelf(ResolvedTarget $target): void
    {
        $instanceId = $target->instance->instanceId->value;
        if (in_array($instanceId, $this->selfInstanceIds, true)) {
            throw new AuthorizationDenied('Aggregator will not forward to its own instance.');
        }
        $base = rtrim($target->instance->baseUrl, '/');
        foreach ($this->selfBaseUrls as $self) {
            if ($base === rtrim($self, '/')) {
                throw new AuthorizationDenied('Aggregator will not forward to its own URL.');
            }
        }
    }

    public static function forInstance(InstanceId $instanceId, string $baseUrl): self
    {
        return new self([$instanceId->value], [$baseUrl]);
    }
}
