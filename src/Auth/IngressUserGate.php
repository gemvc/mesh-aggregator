<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Auth;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;
use Gemvc\Mesh\Contracts\Security\UnverifiedMaterial;

/**
 * Turns unverified external Bearer material into an ingress session.
 *
 * Implementations wrap {@see \Gemvc\Mesh\Contracts\Security\UserAuthenticator}
 * (for example `gemvc/mesh-auth-gemvc`). This interface exists only because the
 * published authenticator does not return source expiry required for Profile D.
 *
 * @throws AuthenticationFailed
 */
interface IngressUserGate
{
    public function authenticate(UnverifiedMaterial $presented): IngressAuthenticatedUser;
}
