<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Adapter\Gemvc;

use Gemvc\Mesh\Aggregator\Ingress\IncomingPathParser;

/**
 * Co-hosted apps keep GEMVC `/api/{Service}/{method}`. Aggregator never replaces that router.
 */
final class GemvcRouteBoundary
{
    public static function shouldUseNativeGemvc(string $path): bool
    {
        return IncomingPathParser::isNativeGemvcPath($path);
    }

    public static function collisionMessage(): string
    {
        return 'Path /api is reserved for native GEMVC routing and cannot be an Aggregator microservice id.';
    }
}
