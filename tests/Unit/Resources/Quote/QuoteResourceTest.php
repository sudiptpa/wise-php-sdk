<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\Quote;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Resources\Quote\Enums\QuoteStatus;
use Sujip\Wise\Resources\Quote\Requests\CreateAuthenticatedQuoteRequest;
use Sujip\Wise\Resources\Quote\Requests\UpdateQuoteRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class QuoteResourceTest extends TestCase
{
    public function test_creates_authenticated_quote_and_builds_request(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/quote.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $quote = $client->quote()->createAuthenticated(123, CreateAuthenticatedQuoteRequest::fixedTarget('USD', 'EUR', 92.5));

        self::assertSame('101', $quote->id);
        self::assertSame(QuoteStatus::Pending, $quote->statusEnum());
        self::assertTrue($quote->isPending());
        self::assertSame('POST', $transport->lastRequest()->getMethod());
        self::assertSame('/v3/profiles/123/quotes', $transport->lastRequest()->getUri()->getPath());
        self::assertSame('Bearer test-token', $transport->lastRequest()->getHeaderLine('Authorization'));
    }

    public function test_creates_unauthenticated_quote_without_authorization_header(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/quote.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $client->quote()->createUnauthenticated(
            new \Sujip\Wise\Resources\Quote\Requests\CreateUnauthenticatedQuoteRequest('USD', 'EUR', 100.0),
        );

        self::assertSame('/v3/quotes', $transport->lastRequest()->getUri()->getPath());
        self::assertFalse($transport->lastRequest()->hasHeader('Authorization'));
    }

    public function test_updates_quote(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/quote.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $client->quote()->update(123, 101, new UpdateQuoteRequest(targetAmount: 90.0));

        self::assertSame('PATCH', $transport->lastRequest()->getMethod());
        self::assertStringContainsString('targetAmount', (string) $transport->lastRequest()->getBody());
    }

    public function test_updates_quote_with_recipient_and_pay_out(): void
    {
        $fixture = json_decode((string) file_get_contents(__DIR__.'/../../../Fixtures/wise/quote.json'), true);
        $fixture['targetAccount'] = 705142594;
        $fixture['payOut'] = 'BANK_TRANSFER';
        $transport = new FakeTransport([Psr7Factory::response(200, (string) json_encode($fixture))]);
        $client = TestClientFactory::make($transport);

        $quote = $client->quote()->update(123, 101, new UpdateQuoteRequest(targetAccount: 705142594, payOut: 'BANK_TRANSFER'));

        self::assertSame(
            ['targetAccount' => 705142594, 'payOut' => 'BANK_TRANSFER'],
            json_decode((string) $transport->lastRequest()->getBody(), true),
        );
        self::assertSame(705142594, $quote->targetAccount);
        self::assertSame('BANK_TRANSFER', $quote->payOut);
    }

    public function test_gets_and_updates_quote_with_uuid_id(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/quote.json');
        $transport = new FakeTransport([
            Psr7Factory::response(200, (string) $fixture),
            Psr7Factory::response(200, (string) $fixture),
        ]);
        $client = TestClientFactory::make($transport);
        $uuid = '6a4c2f0e-1b7d-4c53-9d5e-2f8a9b1c3d4e';

        $client->quote()->get(123, $uuid);
        $client->quote()->update(123, $uuid, new UpdateQuoteRequest(targetAmount: 90.0));

        self::assertSame("/v3/profiles/123/quotes/{$uuid}", $transport->requests()[0]->getUri()->getPath());
        self::assertSame("/v3/profiles/123/quotes/{$uuid}", $transport->requests()[1]->getUri()->getPath());
    }
}
