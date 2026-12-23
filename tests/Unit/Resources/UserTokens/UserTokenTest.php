<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\UserTokens;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Sujip\Wise\Resources\UserTokens\Models\UserToken;

final class UserTokenTest extends TestCase
{
    public function test_hydrates_every_documented_field(): void
    {
        $data = json_decode((string) file_get_contents(__DIR__.'/../../../Fixtures/wise/oauth_token_full.json'), true);

        $token = UserToken::fromArray($data);

        self::assertSame('at_123', $token->accessToken);
        self::assertSame('rt_123', $token->refreshToken);
        self::assertSame(43199, $token->expiresIn);
        self::assertSame('2026-12-24', $token->expiresAt?->format('Y-m-d'));
        self::assertSame(628639201, $token->refreshTokenExpiresIn);
        self::assertSame('2046-12-23', $token->refreshTokenExpiresAt?->format('Y-m-d'));
        self::assertSame('transfers', $token->scope);
        self::assertSame('2026-12-23', $token->createdAt?->format('Y-m-d'));
    }

    public function test_client_credentials_response_without_refresh_fields(): void
    {
        $token = UserToken::fromArray(['access_token' => 'at', 'token_type' => 'bearer', 'expires_in' => 43199]);

        self::assertNull($token->refreshToken);
        self::assertNull($token->refreshTokenExpiresIn);
        self::assertNull($token->scope);
    }

    public function test_expiry_uses_expires_at_when_present(): void
    {
        $token = UserToken::fromArray(['access_token' => 'at', 'expires_in' => 10, 'expires_at' => '2030-01-01T00:00:00Z']);

        self::assertSame('2030-01-01', $token->accessTokenExpiry(new DateTimeImmutable('2026-01-01'))?->format('Y-m-d'));
    }

    public function test_expiry_falls_back_to_now_plus_expires_in(): void
    {
        $token = UserToken::fromArray(['access_token' => 'at', 'expires_in' => 3600]);

        $expiry = $token->accessTokenExpiry(new DateTimeImmutable('2026-01-01T00:00:00Z'));

        self::assertSame('2026-01-01T01:00:00+00:00', $expiry?->format('c'));
    }

    public function test_expiry_is_null_when_unknown(): void
    {
        self::assertNull(UserToken::fromArray(['access_token' => 'at'])->accessTokenExpiry());
    }
}
