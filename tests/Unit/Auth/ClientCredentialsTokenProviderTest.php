<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Sujip\Wise\Auth\AuthMode;
use Sujip\Wise\Auth\ClientCredentialsTokenProvider;
use Sujip\Wise\Config\ClientConfig;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Exceptions\WiseException;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;
use Sujip\Wise\WiseClient;

final class ClientCredentialsTokenProviderTest extends TestCase
{
    private int $now = 1_000_000;

    public function test_fetches_a_token_with_basic_auth_and_client_credentials_grant(): void
    {
        [$provider, $transport] = $this->provider([$this->tokenResponse('at_1', 43199)]);

        self::assertSame('at_1', $provider->getAccessToken());

        $request = $transport->lastRequest();
        self::assertSame('/oauth/token', $request->getUri()->getPath());
        self::assertSame('Basic '.base64_encode('cid:sec'), $request->getHeaderLine('Authorization'));
        self::assertSame('grant_type=client_credentials', (string) $request->getBody());
    }

    public function test_reuses_the_token_until_the_margin(): void
    {
        [$provider, $transport] = $this->provider([$this->tokenResponse('at_1', 3600), $this->tokenResponse('at_2', 3600)]);

        self::assertSame('at_1', $provider->getAccessToken());
        $this->now += 3600 - 61;
        self::assertSame('at_1', $provider->getAccessToken());
        self::assertCount(1, $transport->requests());
    }

    public function test_fetches_a_new_token_inside_the_margin(): void
    {
        [$provider, $transport] = $this->provider([$this->tokenResponse('at_1', 3600), $this->tokenResponse('at_2', 3600)]);

        $provider->getAccessToken();
        $this->now += 3600 - 60;

        self::assertSame('at_2', $provider->getAccessToken());
        self::assertCount(2, $transport->requests());
    }

    public function test_uses_expires_at_when_expires_in_is_missing(): void
    {
        $body = json_encode(['access_token' => 'at_1', 'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $this->now + 3600)], JSON_THROW_ON_ERROR);
        [$provider, $transport] = $this->provider([Psr7Factory::response(200, $body), $this->tokenResponse('at_2', 3600)]);

        $provider->getAccessToken();
        $provider->getAccessToken();

        self::assertCount(1, $transport->requests());
    }

    public function test_does_not_cache_when_expiry_is_unknown(): void
    {
        $body = json_encode(['access_token' => 'at_1'], JSON_THROW_ON_ERROR);
        [$provider, $transport] = $this->provider([Psr7Factory::response(200, $body), Psr7Factory::response(200, $body)]);

        $provider->getAccessToken();
        $provider->getAccessToken();

        self::assertCount(2, $transport->requests());
    }

    public function test_throws_when_wise_returns_no_access_token(): void
    {
        [$provider] = $this->provider([Psr7Factory::response(200, '{"token_type":"bearer"}')]);

        $this->expectException(WiseException::class);
        $provider->getAccessToken();
    }

    public function test_rejects_empty_client_id(): void
    {
        $this->expectException(ValidationException::class);
        new ClientCredentialsTokenProvider(TestClientFactory::make(new FakeTransport([])), '', 'sec');
    }

    public function test_rejects_negative_margin(): void
    {
        $this->expectException(ValidationException::class);
        new ClientCredentialsTokenProvider(TestClientFactory::make(new FakeTransport([])), 'cid', 'sec', -1);
    }

    public function test_api_requests_carry_the_fetched_bearer_token(): void
    {
        $tokenTransport = new FakeTransport([$this->tokenResponse('at_live', 43199)]);
        $provider = new ClientCredentialsTokenProvider($this->tokenClient($tokenTransport), 'cid', 'sec', clock: fn () => $this->now);

        $apiTransport = new FakeTransport([Psr7Factory::response(200, '{"id":1}')]);
        $config = new ClientConfig(authMode: AuthMode::OAuth2, accessTokenProvider: $provider);
        TestClientFactory::make($apiTransport, $config)->request('GET', '/v1/me');

        self::assertSame('Bearer at_live', $apiTransport->lastRequest()->getHeaderLine('Authorization'));
    }

    /**
     * @param  list<ResponseInterface>  $responses
     * @return array{ClientCredentialsTokenProvider, FakeTransport}
     */
    private function provider(array $responses): array
    {
        $transport = new FakeTransport($responses);
        $provider = new ClientCredentialsTokenProvider($this->tokenClient($transport), 'cid', 'sec', clock: fn () => $this->now);

        return [$provider, $transport];
    }

    private function tokenClient(FakeTransport $transport): WiseClient
    {
        return TestClientFactory::make($transport, new ClientConfig(authMode: AuthMode::OAuth2));
    }

    private function tokenResponse(string $token, int $expiresIn): ResponseInterface
    {
        return Psr7Factory::response(200, json_encode(['access_token' => $token, 'token_type' => 'bearer', 'expires_in' => $expiresIn], JSON_THROW_ON_ERROR));
    }
}
