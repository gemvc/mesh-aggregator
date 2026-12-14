<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Http;

use Gemvc\Mesh\Aggregator\Gateway\AggregatorGateway;
use Gemvc\Mesh\Aggregator\Ingress\ExternalRequest;
use Gemvc\Mesh\Aggregator\Ingress\ExternalResponse;
use Gemvc\Mesh\Aggregator\Ingress\IncomingPathParser;
use Gemvc\Mesh\Contracts\Observability\TraceContext;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Http\Payload\ContentMetadata;

/**
 * SAPI-agnostic Aggregator front. Native GEMVC `/api/...` is never handled here.
 */
final readonly class AggregatorHttpKernel
{
    public function __construct(private AggregatorGateway $gateway)
    {
    }

    /**
     * @param array<string, mixed> $server
     * @param array<string, string> $get
     * @param list<array{0: string, 1: string}> $headerEntries
     */
    public function handleRaw(
        array $server,
        array $get,
        array $headerEntries,
        string $body,
        ?TraceContext $trace = null,
    ): ExternalResponse {
        $path = self::path($server);
        if (IncomingPathParser::isNativeGemvcPath($path)) {
            return $this->gateway->handle(
                new ExternalRequest(
                    'GET',
                    $path,
                    new HeaderMap([]),
                    [],
                    new ApplicationPayload('', 'application/octet-stream'),
                ),
                $trace,
            );
        }
        $method = is_string($server['REQUEST_METHOD'] ?? null) ? $server['REQUEST_METHOD'] : 'GET';
        $payload = ContentMetadata::payloadFrom($headerEntries, $body);
        $headers = new HeaderMap(ContentMetadata::withoutPayloadMetadata($headerEntries));
        $query = $get;
        unset($query['_gemvc_url_path']);
        $remote = is_string($server['REMOTE_ADDR'] ?? null) ? $server['REMOTE_ADDR'] : null;

        return $this->gateway->handle(
            new ExternalRequest($method, $path, $headers, $query, $payload, $remote),
            $trace,
        );
    }

    /**
     * @param array<string, mixed> $server
     */
    public static function path(array $server): string
    {
        $uri = $server['REQUEST_URI'] ?? '/';
        if (!is_string($uri) || $uri === '') {
            return '/';
        }
        $path = parse_url($uri, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }
}
