<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Adapter\Registry;

use Gemvc\Mesh\Contracts\Discovery\ResolvedTarget;
use Gemvc\Mesh\Contracts\Discovery\ResolveQuery;
use Gemvc\Mesh\Contracts\Health\InstanceSelector;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Registry\RegistryReader;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Http\Routing\FirstReadyInstanceSelector;
use Gemvc\Mesh\Http\Routing\LogicalRouteResolver;
use Gemvc\Mesh\Http\Routing\StaticServiceResolver;
use Gemvc\Mesh\Registry\Http\DiscoveredPeerCatalog;

/**
 * Resolves from a local {@see RegistryReader}. This is not a remote lookup per internet request
 * when the reader is LocalRegistry or CachedRegistryReader.
 */
final readonly class RegistryBackedResolver implements LogicalRouteResolver
{
    public function __construct(
        private RegistryReader $reader,
        private NetworkId $networkId,
        private bool $allowPlainHttp = false,
        private InstanceSelector $selector = new FirstReadyInstanceSelector(),
    ) {
    }

    public function resolve(ResolveQuery $query, string $apiService, string $apiMethod): ResolvedTarget
    {
        return $this->resolverFor($query)->resolve($query, $apiService, $apiMethod);
    }

    public function resolveRoute(ResolveQuery $query, LogicalRoute $route): ResolvedTarget
    {
        return $this->resolverFor($query)->resolveRoute($query, $route);
    }

    private function resolverFor(ResolveQuery $query): StaticServiceResolver
    {
        $view = $this->reader->lookup($query->serviceId);
        $catalog = DiscoveredPeerCatalog::build([$view], $this->allowPlainHttp);

        return new StaticServiceResolver($catalog, $this->selector, $this->networkId);
    }
}
