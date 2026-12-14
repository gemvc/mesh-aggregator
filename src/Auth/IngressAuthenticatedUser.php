<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Auth;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;

/**
 * Provider-neutral ingress session. Aggregator core never references GEMVC JWT types.
 *
 * Published {@see \Gemvc\Mesh\Contracts\Security\UserAuthenticator} returns only
 * {@see VerifiedUserContext}. Source expiry required for Profile D is supplied by an
 * {@see IngressUserGate} implementation. Expiry is never invented: values below 1 fail closed.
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
