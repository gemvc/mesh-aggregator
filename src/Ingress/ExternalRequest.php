<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Ingress;

use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;

/**
 * Unverified external HTTP request. Headers are not identity.
 *
 * @phpstan-type QueryMap array<string, string>
 */
final readonly class ExternalRequest
{
    /**
     * @param QueryMap $query
     */
    public function __construct(
        public string $method,
        public string $path,
        public HeaderMap $headers,
        public array $query,
        public ApplicationPayload $payload,
        public ?string $clientAddress = null,
    ) {
    }
}
