<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Ingress;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Exception\RouteNotRegisteredException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;

/**
 * Canonical external path `/{microservice}/{service}/{method}`.
 * Native GEMVC `/api/{Service}/{method}` is never parsed as Aggregator routing.
 */
final class IncomingPathParser
{
    public const GEMVC_NATIVE_PREFIX = 'api';

    public static function parse(string $httpMethod, string $path): LogicalRoute
    {
        $method = HttpMethod::tryFrom(strtoupper($httpMethod));
        if (!$method instanceof HttpMethod) {
            throw new RouteNotRegisteredException('HTTP method is not accepted on Aggregator ingress.');
        }
        $trimmed = self::normalizePath($path);
        $segments = explode('/', $trimmed);
        if (count($segments) !== 3) {
            throw new RouteNotRegisteredException('Aggregator path must be /{microservice}/{service}/{method}.');
        }
        if ($segments[0] === self::GEMVC_NATIVE_PREFIX) {
            throw new RouteNotRegisteredException('Native GEMVC /api routes are not Aggregator routes.');
        }
        try {
            $serviceId = new ServiceId($segments[0]);
        } catch (InvalidContractException $exception) {
            throw new RouteNotRegisteredException('Microservice id is not a Mesh service id.', 0, $exception);
        }
        try {
            return new LogicalRoute($serviceId, $segments[1], $segments[2], $method);
        } catch (InvalidContractException $exception) {
            throw new RouteNotRegisteredException('Aggregator path segments are invalid.', 0, $exception);
        }
    }

    public static function isNativeGemvcPath(string $path): bool
    {
        $trimmed = ltrim($path, '/');
        $first = explode('/', $trimmed, 2)[0];

        return strtolower($first) === self::GEMVC_NATIVE_PREFIX;
    }

    private static function normalizePath(string $path): string
    {
        if ($path === '' || $path[0] !== '/') {
            throw new RouteNotRegisteredException('Aggregator path must be absolute.');
        }
        if (str_contains($path, '\\') || str_contains($path, "\0")) {
            throw new RouteNotRegisteredException('Aggregator path contains invalid characters.');
        }
        $decoded = rawurldecode($path);
        if (str_contains($decoded, '//') || str_contains($decoded, '\\')) {
            throw new RouteNotRegisteredException('Aggregator path must not contain empty or traversal segments.');
        }
        $trimmed = trim($decoded, '/');
        if ($trimmed === '') {
            throw new RouteNotRegisteredException('Aggregator path is empty.');
        }
        foreach (explode('/', $trimmed) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new RouteNotRegisteredException('Aggregator path must not contain empty or traversal segments.');
            }
        }

        return $trimmed;
    }
}
