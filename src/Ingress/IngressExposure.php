<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Ingress;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;

/**
 * One explicitly exposed internet operation. Registry publication is not exposure.
 *
 * @phpstan-type PermissionList list<string>
 */
final readonly class IngressExposure
{
    /**
     * @param PermissionList $permissions
     */
    public function __construct(
        public LogicalRoute $route,
        public IngressAuth $auth,
        public array $permissions,
        public int $maxBodyBytes,
        public float $timeoutSeconds,
        public ?string $requiredTenant = null,
    ) {
        if ($auth === IngressAuth::User && $permissions === []) {
            throw new InvalidContractException('Authenticated ingress requires explicit permissions.');
        }
        if ($auth === IngressAuth::Public && $permissions !== []) {
            throw new InvalidContractException('Public ingress cannot attach user permissions.');
        }
        foreach ($permissions as $permission) {
            if (preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/', $permission) !== 1) {
                throw new InvalidContractException('Ingress permission must be an explicit identifier.');
            }
        }
        if ($maxBodyBytes < 1 || $maxBodyBytes > 1048576) {
            throw new InvalidContractException('Ingress body limit must be 1 to 1048576 bytes.');
        }
        if (!is_finite($timeoutSeconds) || $timeoutSeconds <= 0 || $timeoutSeconds > 120) {
            throw new InvalidContractException('Ingress timeout must be greater than 0 and at most 120 seconds.');
        }
        if ($requiredTenant !== null && $requiredTenant === '') {
            throw new InvalidContractException('Required tenant, when set, must be non-empty.');
        }
    }

    public function destination(): ServiceId
    {
        return $this->route->serviceId;
    }

    public function httpMethod(): HttpMethod
    {
        return $this->route->httpMethod;
    }
}
