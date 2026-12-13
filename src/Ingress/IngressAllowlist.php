<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Ingress;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Exception\RouteNotRegisteredException;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;

/**
 * Default deny. No wildcards. Duplicate routes are rejected at construction.
 */
final class IngressAllowlist
{
    /** @var array<string, IngressExposure> */
    private array $exposures = [];

    public function expose(IngressExposure $exposure): void
    {
        $key = self::key($exposure->route);
        if (isset($this->exposures[$key])) {
            throw new InvalidContractException('Ingress route is already exposed.');
        }
        $this->exposures[$key] = $exposure;
    }

    public function require(LogicalRoute $route): IngressExposure
    {
        $key = self::key($route);
        if (!isset($this->exposures[$key])) {
            throw new RouteNotRegisteredException('Operation is not exposed on this Aggregator.');
        }

        return $this->exposures[$key];
    }

    public function isExposed(LogicalRoute $route): bool
    {
        return isset($this->exposures[self::key($route)]);
    }

    private static function key(LogicalRoute $route): string
    {
        return strtoupper($route->httpMethod->value)
            . "\0" . $route->serviceId->value
            . "\0" . $route->apiService
            . "\0" . $route->apiMethod;
    }
}
