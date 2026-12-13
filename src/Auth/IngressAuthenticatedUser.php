<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Auth;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;

/**
 * Ingress session after {@see \Gemvc\Mesh\Contracts\Security\UserAuthenticator}.
 *
 * Published {@see \Gemvc\Mesh\Contracts\Security\UserAuthenticator} returns only
 * {@see VerifiedUserContext}. Source expiry and tenant mapping required to issue a
 * User Delegation Statement live on the GEMVC adapter (`GemvcAuthenticatedUser`).
 * This type does not parse JWT and is not a second identity system.
 */
final readonly class IngressAuthenticatedUser
{
    public function __construct(
        public VerifiedUserContext $user,
        public int $sourceExpiresAt,
        public ?string $tenant = null,
    ) {
        if ($sourceExpiresAt < 1) {
            throw new InvalidContractException('Source user authorization expiry cannot be established.');
        }
    }
}
