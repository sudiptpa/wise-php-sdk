<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\UserTokens;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\UserTokens\Requests\CreateUserTokenRequest;

final class CreateUserTokenRequestTest extends TestCase
{
    public function test_client_credentials_form_has_only_the_grant_type(): void
    {
        $request = CreateUserTokenRequest::clientCredentials('cid', 'sec');

        self::assertSame(['grant_type' => 'client_credentials'], $request->toForm());
    }

    public function test_authorization_code_form_matches_the_documented_fields(): void
    {
        $request = CreateUserTokenRequest::authorizationCode('cid', 'sec', 'abc', 'https://example.com/cb');

        self::assertSame([
            'grant_type' => 'authorization_code',
            'client_id' => 'cid',
            'code' => 'abc',
            'redirect_uri' => 'https://example.com/cb',
        ], $request->toForm());
    }

    public function test_refresh_token_form_has_only_grant_and_token(): void
    {
        $request = CreateUserTokenRequest::refreshToken('cid', 'sec', 'rt');

        self::assertSame(['grant_type' => 'refresh_token', 'refresh_token' => 'rt'], $request->toForm());
    }

    public function test_registration_code_for_email_sends_the_email(): void
    {
        $request = CreateUserTokenRequest::registrationCodeForEmail('cid', 'sec', 'user@example.com', str_repeat('a', 32));

        self::assertSame([
            'grant_type' => 'registration_code',
            'client_id' => 'cid',
            'email' => 'user@example.com',
            'registration_code' => str_repeat('a', 32),
        ], $request->toForm());
    }

    public function test_basic_auth_header_encodes_client_id_and_secret(): void
    {
        $request = CreateUserTokenRequest::clientCredentials('cid', 'sec');

        self::assertSame('Basic '.base64_encode('cid:sec'), $request->basicAuthHeader());
    }

    /** @return iterable<string, array{CreateUserTokenRequest}> */
    public static function allBuilders(): iterable
    {
        yield 'client_credentials' => [CreateUserTokenRequest::clientCredentials('cid', 'top-secret')];
        yield 'authorization_code' => [CreateUserTokenRequest::authorizationCode('cid', 'top-secret', 'abc', 'https://example.com/cb')];
        yield 'refresh_token' => [CreateUserTokenRequest::refreshToken('cid', 'top-secret', 'rt')];
        yield 'registration_code_for_email' => [CreateUserTokenRequest::registrationCodeForEmail('cid', 'top-secret', 'user@example.com', 'code')];
    }

    #[DataProvider('allBuilders')]
    public function test_client_secret_is_never_in_the_form(CreateUserTokenRequest $request): void
    {
        self::assertArrayNotHasKey('client_secret', $request->toForm());
        self::assertStringNotContainsString('top-secret', http_build_query($request->toForm()));
    }

    /** @return iterable<string, array{callable(): CreateUserTokenRequest}> */
    public static function invalidInputs(): iterable
    {
        yield 'empty client id' => [fn () => CreateUserTokenRequest::clientCredentials('', 'sec')];
        yield 'blank client secret' => [fn () => CreateUserTokenRequest::clientCredentials('cid', '  ')];
        yield 'empty code' => [fn () => CreateUserTokenRequest::authorizationCode('cid', 'sec', '', 'https://example.com/cb')];
        yield 'bad redirect uri' => [fn () => CreateUserTokenRequest::authorizationCode('cid', 'sec', 'abc', 'nope')];
        yield 'empty refresh token' => [fn () => CreateUserTokenRequest::refreshToken('cid', 'sec', '')];
        yield 'bad email' => [fn () => CreateUserTokenRequest::registrationCodeForEmail('cid', 'sec', 'not-an-email', 'code')];
        yield 'empty registration code' => [fn () => CreateUserTokenRequest::registrationCodeForEmail('cid', 'sec', 'user@example.com', '')];
    }

    /** @param  callable(): CreateUserTokenRequest  $build */
    #[DataProvider('invalidInputs')]
    public function test_rejects_invalid_input(callable $build): void
    {
        $this->expectException(ValidationException::class);
        $build();
    }
}
