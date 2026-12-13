<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Ingress;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;
use Gemvc\Mesh\Contracts\Security\UnverifiedMaterial;

final class BearerExtractor
{
    public const SCHEME = 'Bearer';

    public static function from(ExternalRequest $request): UnverifiedMaterial
    {
        $values = $request->headers->values('Authorization');
        if (count($values) !== 1) {
            throw new AuthenticationFailed('External Authorization Bearer token is missing or ambiguous.');
        }
        if (preg_match('/^Bearer\s+(\S+)$/i', trim($values[0]), $matches) !== 1) {
            throw new AuthenticationFailed('External Authorization scheme must be Bearer.');
        }

        return new UnverifiedMaterial(self::SCHEME, $matches[1]);
    }
}
