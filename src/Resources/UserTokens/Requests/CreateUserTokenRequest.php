<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\UserTokens\Requests;

use Sujip\Wise\Exceptions\ValidationException;

/**
 * Request for `POST /oauth/token`.
 *
 * Wise authenticates the client with HTTP Basic auth (client id and secret), so the secret is not part
 * of the form body. Send {@see self::basicAuthHeader()} as the `Authorization` header.
 *
 * @see https://docs.wise.com/guides/developer/auth-and-security/oauth-2-setup
 */
final readonly class CreateUserTokenRequest
{
    /** @param array<string, mixed> $form */
    private function __construct(
        private array $form,
        private string $clientId,
        private string $clientSecret,
    ) {
        if ($this->form === []) {
            throw new ValidationException('form cannot be empty for user token request.');
        }
    }

    /**
     * Application-level token. Valid for 12 hours and returned without a refresh token.
     */
    public static function clientCredentials(string $clientId, string $clientSecret): self
    {
        self::assertCredentials($clientId, $clientSecret);

        return new self(['grant_type' => 'client_credentials'], $clientId, $clientSecret);
    }

    public static function authorizationCode(
        string $clientId,
        string $clientSecret,
        string $code,
        string $redirectUri,
    ): self {
        self::assertCredentials($clientId, $clientSecret);
        self::assertNonEmpty($code, 'code');
        self::assertValidUrl($redirectUri, 'redirectUri');

        return new self([
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ], $clientId, $clientSecret);
    }

    public static function refreshToken(string $clientId, string $clientSecret, string $refreshToken): self
    {
        self::assertCredentials($clientId, $clientSecret);
        self::assertNonEmpty($refreshToken, 'refreshToken');

        return new self([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ], $clientId, $clientSecret);
    }

    /**
     * Wise requires the email of the user that the registration code was created for.
     */
    public static function registrationCodeForEmail(
        string $clientId,
        string $clientSecret,
        string $email,
        string $registrationCode,
    ): self {
        self::assertCredentials($clientId, $clientSecret);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException('email must be a valid email address.');
        }
        self::assertNonEmpty($registrationCode, 'registrationCode');

        return new self([
            'grant_type' => 'registration_code',
            'client_id' => $clientId,
            'email' => $email,
            'registration_code' => $registrationCode,
        ], $clientId, $clientSecret);
    }

    /**
     * @deprecated Wise requires the user's email for this grant and this builder cannot send it.
     *             Use {@see self::registrationCodeForEmail()}.
     */
    public static function registrationCode(
        string $clientId,
        string $clientSecret,
        string $registrationCode,
    ): self {
        self::assertCredentials($clientId, $clientSecret);
        self::assertNonEmpty($registrationCode, 'registrationCode');

        return new self([
            'grant_type' => 'registration_code',
            'client_id' => $clientId,
            'registration_code' => $registrationCode,
        ], $clientId, $clientSecret);
    }

    /** @return array<string, mixed> */
    public function toForm(): array
    {
        return $this->form;
    }

    public function basicAuthHeader(): string
    {
        return 'Basic '.base64_encode($this->clientId.':'.$this->clientSecret);
    }

    private static function assertCredentials(string $clientId, string $clientSecret): void
    {
        self::assertNonEmpty($clientId, 'clientId');
        self::assertNonEmpty($clientSecret, 'clientSecret');
    }

    private static function assertNonEmpty(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new ValidationException($field.' cannot be empty.');
        }
    }

    private static function assertValidUrl(string $value, string $field): void
    {
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            throw new ValidationException($field.' must be a valid URL.');
        }
    }
}
