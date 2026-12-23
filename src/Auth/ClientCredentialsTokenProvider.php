<?php

declare(strict_types=1);

namespace Sujip\Wise\Auth;

use Closure;
use Sujip\Wise\Contracts\AccessTokenProviderInterface;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Exceptions\WiseException;
use Sujip\Wise\Resources\UserTokens\Requests\CreateUserTokenRequest;
use Sujip\Wise\WiseClient;

/**
 * Gets a client credentials token from `POST /oauth/token` and keeps it in memory until it is close
 * to expiring, then gets a new one. Wise tokens last 12 hours.
 *
 * The cache lives as long as this object. Store the token yourself if you need to share it between
 * processes.
 *
 * `$tokenClient` only sends the token request, which needs no bearer token. Build it from a
 * {@see \Sujip\Wise\Config\ClientConfig} without an access token provider.
 *
 * @see https://docs.wise.com/guides/developer/auth-and-security/client-credentials-token
 */
final class ClientCredentialsTokenProvider implements AccessTokenProviderInterface
{
    private readonly CreateUserTokenRequest $request;

    private ?string $accessToken = null;

    private ?int $validUntil = null;

    /**
     * @param  int  $expiryMarginSeconds  Ask for a new token this many seconds before the current one expires.
     * @param  (Closure(): int)|null  $clock  Returns the current Unix time. Defaults to time().
     */
    public function __construct(
        private readonly WiseClient $tokenClient,
        string $clientId,
        string $clientSecret,
        private readonly int $expiryMarginSeconds = 60,
        private readonly ?Closure $clock = null,
    ) {
        if ($this->expiryMarginSeconds < 0) {
            throw new ValidationException('expiryMarginSeconds cannot be negative.');
        }

        $this->request = CreateUserTokenRequest::clientCredentials($clientId, $clientSecret);
    }

    public function getAccessToken(): string
    {
        $now = $this->now();

        if ($this->accessToken !== null && $this->validUntil !== null && $now < $this->validUntil - $this->expiryMarginSeconds) {
            return $this->accessToken;
        }

        $token = $this->tokenClient->userTokens()->create($this->request);
        if ($token->accessToken === null || $token->accessToken === '') {
            throw new WiseException('Wise did not return an access token.');
        }

        $this->accessToken = $token->accessToken;
        $this->validUntil = $token->expiresIn !== null
            ? $now + $token->expiresIn
            : $token->expiresAt?->getTimestamp();

        return $this->accessToken;
    }

    private function now(): int
    {
        return $this->clock === null ? time() : ($this->clock)();
    }
}
