<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Unit;

use Gemvc\Mesh\Aggregator\Auth\IngressAuthenticatedUser;
use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;
use PHPUnit\Framework\TestCase;

final class IngressAuthenticatedUserTest extends TestCase
{
    public function testMissingSourceExpiryIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new IngressAuthenticatedUser(
            new VerifiedUserContext('1', 'https://issuer.test', ['clerk'], 'mesh://lab'),
            0,
            'acme',
        );
    }

    public function testSessionPreservesIdentityExpiryAndTenant(): void
    {
        $user = new VerifiedUserContext('42', 'https://issuer.test', ['clerk'], 'mesh://lab');
        $session = new IngressAuthenticatedUser($user, 1_800_000_000, 'acme');
        self::assertSame('42', $session->user->userId);
        self::assertSame(1_800_000_000, $session->sourceExpiresAt);
        self::assertSame('acme', $session->tenant);
        self::assertSame(IngressAuthenticatedUser::class, $session::class);
    }
}
