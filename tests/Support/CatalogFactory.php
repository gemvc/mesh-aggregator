<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Support;

use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\KeyId;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;
use Gemvc\Mesh\Contracts\Manifest\HttpEndpoint;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;
use Gemvc\Mesh\Contracts\Manifest\OperationRef;
use Gemvc\Mesh\Contracts\Manifest\ServiceDefinition;
use Gemvc\Mesh\Contracts\Manifest\TransportKind;
use Gemvc\Mesh\Contracts\Registry\InstanceRecord;
use Gemvc\Mesh\Contracts\Security\AuthorizationPolicy;
use Gemvc\Mesh\Contracts\Security\AuthRequirement;
use Gemvc\Mesh\Contracts\Support\PublicMaterial;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use Gemvc\Mesh\Http\Destination\TransportPolicy;
use Gemvc\Mesh\Http\Routing\StaticPeer;
use Gemvc\Mesh\Http\Routing\StaticServiceCatalog;

final class CatalogFactory
{
    public const NETWORK = 'lab-net';

    public const CONTRACT = 'lab-1';

    /**
     * @param list<HttpEndpoint> $endpoints
     */
    public static function catalog(
        string $serviceId,
        array $endpoints,
        string $baseUrl = 'https://inventory.mesh.test',
        string $instanceId = 'inventory-01',
    ): StaticServiceCatalog {
        $network = new NetworkId(self::NETWORK);
        $service = new ServiceId($serviceId);
        $now = UtcTimestamp::parse('2026-06-01T00:00:00Z');
        $later = UtcTimestamp::parse('2026-07-01T00:00:00Z');
        $definition = new ServiceDefinition(
            2,
            $network,
            $service,
            self::CONTRACT,
            new Revision(1),
            $now,
            $later,
            [TransportKind::Http],
            $endpoints,
            [],
            [],
            [new TrustAnchor(new KeyId('issuer1'), 'RS256', new PublicMaterial('-----BEGIN PUBLIC KEY-----\nMIIB\n-----END PUBLIC KEY-----'))],
        );
        $instance = new InstanceRecord($service, new InstanceId($instanceId), new Revision(1), $baseUrl, $later);
        $catalog = new StaticServiceCatalog();
        $catalog->add(new StaticPeer(
            $definition,
            $instance,
            new TransportPolicy($service, $instance->instanceId, $baseUrl, false),
        ));

        return $catalog;
    }

    public static function publicPing(): HttpEndpoint
    {
        return new HttpEndpoint(
            new OperationRef('Inventory', 'publicPing', new AuthorizationPolicy(AuthRequirement::Public, []), true),
            HttpMethod::Post,
            '/api/Inventory/publicPing',
        );
    }

    public static function workloadEcho(): HttpEndpoint
    {
        return new HttpEndpoint(
            new OperationRef('Inventory', 'echo', new AuthorizationPolicy(AuthRequirement::Workload, ['inventory.echo']), true),
            HttpMethod::Post,
            '/api/Inventory/echo',
        );
    }

    public static function userOnly(): HttpEndpoint
    {
        return new HttpEndpoint(
            new OperationRef(
                'Inventory',
                'userOnly',
                new AuthorizationPolicy(AuthRequirement::User, ['inventory.user-only']),
                true,
            ),
            HttpMethod::Post,
            '/api/Inventory/userOnly',
        );
    }

    public static function errorDemo(): HttpEndpoint
    {
        return new HttpEndpoint(
            new OperationRef(
                'Inventory',
                'errorDemo',
                new AuthorizationPolicy(AuthRequirement::Public, []),
                true,
            ),
            HttpMethod::Post,
            '/api/Inventory/errorDemo',
        );
    }
}
