<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Gateway;

use Gemvc\Mesh\Aggregator\Ingress\ExternalResponse;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Contracts\Transport\InvocationResponse;

final class ExternalResponseSanitizer
{
    /** @var list<string> */
    private const STRIP = [
        'server',
        'x-powered-by',
        'x-gemvc-workload-token',
        'x-gemvc-response-document',
        'x-gemvc-response-signature',
        'x-gemvc-delegator-grant',
        'x-gemvc-delegator-grant-signature',
        'x-gemvc-user-delegation',
        'x-gemvc-schema-ref',
    ];

    public static function fromInvocation(InvocationResponse $response): ExternalResponse
    {
        $kept = [];
        foreach ($response->headers->entries as $entry) {
            if (in_array(strtolower($entry[0]), self::STRIP, true)) {
                continue;
            }
            if (str_starts_with(strtolower($entry[0]), 'x-gemvc-')) {
                continue;
            }
            $kept[] = $entry;
        }

        return new ExternalResponse($response->status, new HeaderMap($kept), $response->payload);
    }
}
