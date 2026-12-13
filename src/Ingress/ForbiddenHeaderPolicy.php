<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Ingress;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;
use Gemvc\Mesh\Http\Headers\MeshHttpHeaders;
use Gemvc\Mesh\Http\Headers\MeshSecurityHeaders;

/**
 * External ingress never treats Mesh security headers or unsigned identity headers as credentials.
 */
final class ForbiddenHeaderPolicy
{
    /**
     * @param list<array{0: string, 1: string}> $entries
     */
    public static function assertExternal(array $entries): void
    {
        MeshSecurityHeaders::rejectSpoofedUserHeaders($entries);
        if (MeshSecurityHeaders::hasAnyDelegationHeader($entries)) {
            throw new AuthenticationFailed('Mesh delegation headers are not accepted on external ingress.');
        }
        $workload = MeshSecurityHeaders::values($entries, MeshHttpHeaders::WORKLOAD_TOKEN);
        $responseDoc = MeshSecurityHeaders::values($entries, MeshHttpHeaders::RESPONSE_DOCUMENT);
        $responseSig = MeshSecurityHeaders::values($entries, MeshHttpHeaders::RESPONSE_SIGNATURE);
        if ($workload !== [] || $responseDoc !== [] || $responseSig !== []) {
            throw new AuthenticationFailed('Mesh security headers are not accepted on external ingress.');
        }
        foreach ($entries as $entry) {
            $name = strtolower($entry[0]);
            if ($name === 'x-forwarded-host' && self::looksLikeDestinationOverride($entry[1])) {
                throw new AuthenticationFailed('Caller-controlled destination headers are not accepted.');
            }
        }
    }

    private static function looksLikeDestinationOverride(string $value): bool
    {
        return str_contains($value, '://') || str_contains($value, '/');
    }
}
