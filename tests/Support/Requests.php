<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Support;

use Gemvc\Mesh\Aggregator\Ingress\ExternalRequest;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;

final class Requests
{
    /**
     * @param list<array{0: string, 1: string}> $headers
     * @param array<string, string> $query
     */
    public static function post(
        string $path,
        string $body = '{"n":1}',
        array $headers = [],
        string $mediaType = 'application/json',
        array $query = [],
    ): ExternalRequest {
        return new ExternalRequest(
            'POST',
            $path,
            new HeaderMap($headers),
            $query,
            new ApplicationPayload($body, $mediaType),
        );
    }
}
