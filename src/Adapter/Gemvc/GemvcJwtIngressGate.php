<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Adapter\Gemvc;

use Gemvc\Mesh\Aggregator\Auth\IngressAuthenticatedUser;
use Gemvc\Mesh\Aggregator\Auth\IngressUserGate;
use Gemvc\Mesh\Auth\Gemvc\GemvcJwtUserAuthenticator;
use Gemvc\Mesh\Contracts\Security\UnverifiedMaterial;

/**
 * Optional adapter: mesh-auth-gemvc session including source expiry and tenant.
 * Aggregator core does not depend on JWTToken.
 */
final readonly class GemvcJwtIngressGate implements IngressUserGate
{
    public function __construct(private GemvcJwtUserAuthenticator $authenticator)
    {
    }

    public function authenticate(UnverifiedMaterial $presented): IngressAuthenticatedUser
    {
        $session = $this->authenticator->authenticateUser($presented);

        return new IngressAuthenticatedUser($session->user, $session->sourceExpiresAt, $session->tenant);
    }
}
