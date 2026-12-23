<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\UserTokens;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\AuthException;
use Sujip\Wise\Resources\UserTokens\Requests\CreateUserTokenRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class UserTokensResourceTest extends TestCase
{
    public function test_creates_user_token_with_form_payload_and_no_auth_header(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/user_token.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $token = $client->userTokens()->create(CreateUserTokenRequest::refreshToken('cid', 'sec', 'rt'));

        self::assertSame('at_123', $token->accessToken);
        self::assertSame('/oauth/token', $transport->lastRequest()->getUri()->getPath());
        self::assertSame('application/x-www-form-urlencoded', $transport->lastRequest()->getHeaderLine('Content-Type'));
        self::assertSame('Basic '.base64_encode('cid:sec'), $transport->lastRequest()->getHeaderLine('Authorization'));
        self::assertSame('grant_type=refresh_token&refresh_token=rt', (string) $transport->lastRequest()->getBody());
    }

    public function test_client_credentials_token_is_requested_with_basic_auth(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/oauth_token_full.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $token = $client->userTokens()->create(CreateUserTokenRequest::clientCredentials('cid', 'sec'));

        self::assertSame('POST', $transport->lastRequest()->getMethod());
        self::assertSame('/oauth/token', $transport->lastRequest()->getUri()->getPath());
        self::assertSame('Basic '.base64_encode('cid:sec'), $transport->lastRequest()->getHeaderLine('Authorization'));
        self::assertSame('grant_type=client_credentials', (string) $transport->lastRequest()->getBody());
        self::assertSame('transfers', $token->scope);
    }

    public function test_oauth_error_description_is_used_as_the_message(): void
    {
        $body = '{"error":"invalid_client","error_description":"Client authentication failed"}';
        $transport = new FakeTransport([Psr7Factory::response(401, $body)]);
        $client = TestClientFactory::make($transport);

        try {
            $client->userTokens()->create(CreateUserTokenRequest::clientCredentials('cid', 'bad'));
            self::fail('Expected AuthException.');
        } catch (AuthException $e) {
            self::assertSame('Client authentication failed', $e->getMessage());
            self::assertSame(401, $e->getCode());
        }
    }
}
