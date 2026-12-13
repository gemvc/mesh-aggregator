<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Support;

use Firebase\JWT\JWT;
use Gemvc\Http\JWTToken;

final class JwtTokens
{
    public const SECRET = 'mesh-auth-gemvc-test-secret-32b!!';

    public const ISSUER = 'https://auth.gemvc.test';

    public const AUDIENCE = 'mesh://gemvc-mesh-lab';

    public static function configureAudience(): void
    {
        $_ENV['TOKEN_SECRET'] = self::SECRET;
        $_ENV['TOKEN_ISSUER'] = self::ISSUER;
        $_ENV['TOKEN_VERIFY_ALG'] = 'HS256';
        $_ENV['TOKEN_AUDIENCE'] = self::AUDIENCE;
        $_ENV['ACCESS_TOKEN_VALIDATION_IN_SECONDS'] = '300';
        $_ENV['REFRESH_TOKEN_VALIDATION_IN_SECONDS'] = '3600';
    }

    public static function access(int $userId = 42, ?string $role = 'clerk'): string
    {
        self::configureAudience();
        $jwt = new JWTToken();
        $jwt->role = $role;
        $jwt->company_id = 7;
        $jwt->branch_id = 3;

        return $jwt->createAccessToken($userId);
    }

    public static function refresh(int $userId = 42): string
    {
        self::configureAudience();
        $jwt = new JWTToken();
        $jwt->role = 'clerk';

        return $jwt->createRefreshToken($userId);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    public static function encode(array $overrides = [], string $secret = self::SECRET): string
    {
        $now = time();
        $payload = array_merge([
            'token_id' => bin2hex(random_bytes(8)),
            'user_id' => 42,
            'company_id' => 7,
            'iss' => self::ISSUER,
            'aud' => self::AUDIENCE,
            'iat' => $now,
            'exp' => $now + 300,
            'type' => 'access',
            'payload' => new \stdClass(),
            'role' => 'clerk',
            'branch_id' => 3,
        ], $overrides);

        return JWT::encode($payload, $secret, 'HS256');
    }
}
