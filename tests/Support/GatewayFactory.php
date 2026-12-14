<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Support;

use Gemvc\Http\Auth\Hs256TokenVerifier;
use Gemvc\Mesh\Aggregator\Adapter\Gemvc\GemvcJwtIngressGate;
use Gemvc\Mesh\Aggregator\Auth\IngressUserGate;
use Gemvc\Mesh\Aggregator\Gateway\AggregatorGateway;
use Gemvc\Mesh\Aggregator\Ingress\IngressAllowlist;
use Gemvc\Mesh\Aggregator\Ingress\IngressAuth;
use Gemvc\Mesh\Aggregator\Ingress\IngressExposure;
use Gemvc\Mesh\Aggregator\Invoke\DownstreamInvoker;
use Gemvc\Mesh\Aggregator\Routing\AggregatorRouteResolver;
use Gemvc\Mesh\Aggregator\Routing\SelfDestinationGuard;
use Gemvc\Mesh\Auth\Gemvc\GemvcJwtAuthenticationProfile;
use Gemvc\Mesh\Auth\Gemvc\GemvcJwtUserAuthenticator;
use Gemvc\Mesh\Auth\Gemvc\GemvcTenantMapping;
use Gemvc\Mesh\Contracts\Delegation\RolePermissionMap;
use Gemvc\Mesh\Contracts\Delegation\UserAuthenticationPolicy;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Http\Routing\FirstReadyInstanceSelector;
use Gemvc\Mesh\Http\Routing\StaticServiceResolver;

final class GatewayFactory
{
    public static function allowlist(): IngressAllowlist
    {
        $list = new IngressAllowlist();
        $list->expose(new IngressExposure(
            new LogicalRoute(new ServiceId('inventory'), 'Inventory', 'publicPing', HttpMethod::Post),
            IngressAuth::Public,
            [],
            65536,
            5.0,
        ));
        $list->expose(new IngressExposure(
            new LogicalRoute(new ServiceId('inventory'), 'Inventory', 'userOnly', HttpMethod::Post),
            IngressAuth::User,
            ['inventory.user-only'],
            65536,
            5.0,
            'acme',
        ));
        $list->expose(new IngressExposure(
            new LogicalRoute(new ServiceId('inventory'), 'Inventory', 'errorDemo', HttpMethod::Post),
            IngressAuth::Public,
            [],
            65536,
            5.0,
        ));

        return $list;
    }

    public static function jwtGate(): IngressUserGate
    {
        $policy = new UserAuthenticationPolicy(
            [JwtTokens::ISSUER],
            [JwtTokens::AUDIENCE],
        );
        $profile = GemvcJwtAuthenticationProfile::strict(
            $policy,
            new Hs256TokenVerifier(JwtTokens::SECRET),
            GemvcTenantMapping::fromCompanyId([7 => 'acme']),
        );

        return new GemvcJwtIngressGate(new GemvcJwtUserAuthenticator($profile));
    }

    public static function gateway(
        DownstreamInvoker $invoker,
        ?SelfDestinationGuard $loops = null,
        ?IngressAllowlist $allowlist = null,
    ): AggregatorGateway {
        $allowlist ??= self::allowlist();
        $clock = new FixedClock(\Gemvc\Mesh\Contracts\Support\UtcTimestamp::parse('2026-06-01T00:00:00Z'));
        $catalog = CatalogFactory::catalog('inventory', [
            CatalogFactory::publicPing(),
            CatalogFactory::workloadEcho(),
            CatalogFactory::userOnly(),
            CatalogFactory::errorDemo(),
        ]);
        $resolver = new AggregatorRouteResolver(
            $allowlist,
            new StaticServiceResolver($catalog, new FirstReadyInstanceSelector(), new NetworkId(CatalogFactory::NETWORK)),
            CatalogFactory::CONTRACT,
            $clock,
            $loops ?? new SelfDestinationGuard(),
        );

        return new AggregatorGateway(
            $allowlist,
            $resolver,
            $invoker,
            self::jwtGate(),
            new RolePermissionMap(['clerk' => ['inventory.user-only']]),
        );
    }
}
