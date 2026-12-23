<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\Comparison;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\Comparison\Requests\CompareProvidersRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class ComparisonResourceTest extends TestCase
{
    public function test_hydrates_providers_and_quotes(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture())]);
        $client = TestClientFactory::make($transport);

        $result = $client->comparison()->get(CompareProvidersRequest::forSendAmount('gbp', 'eur', 1000));

        $request = $transport->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('/v4/comparisons', $request->getUri()->getPath());
        self::assertSame('sourceCurrency=GBP&targetCurrency=EUR&sendAmount=1000', $request->getUri()->getQuery());
        self::assertSame('SEND', $result->amountType);
        self::assertSame(1000.0, $result->amount);
        self::assertSame(['bank', 'moneyTransferProvider'], $result->providerTypes);
        self::assertCount(3, $result->providers);

        $wise = $result->provider('wise');
        self::assertNotNull($wise);
        self::assertSame('moneyTransferProvider', $wise->type);
        self::assertFalse($wise->partner);
        self::assertSame('Wise', $wise->logos['altText']);
        self::assertCount(1, $wise->quotes);
        $quote = $wise->quotes[0];
        self::assertSame(1.19493, $quote->rate);
        self::assertSame(3.88, $quote->fee);
        self::assertSame(1190.29, $quote->receivedAmount);
        self::assertNull($quote->sendAmount);
        self::assertSame('PT1S', $quote->deliveryMin);
        self::assertTrue($quote->providerGivesDeliveryEstimate);
        self::assertSame('2026-12-23', $quote->dateCollected?->format('Y-m-d'));
        self::assertNull($result->provider('missing'));
    }

    public function test_recipient_gets_amount_and_filters_are_sent(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '{}')]);
        $client = TestClientFactory::make($transport);

        $client->comparison()->get(CompareProvidersRequest::forRecipientGetsAmount('GBP', 'EUR', 250.5, [
            'sourceCountry' => 'gb',
            'targetCountry' => 'DE',
            'providerTypes' => ['bank', 'moneyTransferProvider'],
            'providers' => ['wise', 'monzo'],
            'filter' => 'POPULAR',
            'numberOfProviders' => 3,
            'excludePartners' => false,
            'includeWise' => true,
        ]));

        parse_str($transport->lastRequest()->getUri()->getQuery(), $query);
        self::assertSame([
            'sourceCurrency' => 'GBP',
            'targetCurrency' => 'EUR',
            'recipientGetsAmount' => '250.5',
            'sourceCountry' => 'GB',
            'targetCountry' => 'DE',
            'filter' => 'POPULAR',
            'numberOfProviders' => '3',
            'providerTypes' => 'bank,moneyTransferProvider',
            'providers' => 'wise,monzo',
            'excludePartners' => 'false',
            'includeWise' => 'true',
        ], $query);
    }

    public function test_an_empty_response_gives_an_empty_comparison(): void
    {
        $client = TestClientFactory::make(new FakeTransport([Psr7Factory::response(200, '{}')]));

        $result = $client->comparison()->get(CompareProvidersRequest::forSendAmount('GBP', 'EUR', 10));

        self::assertSame([], $result->providers);
        self::assertSame([], $result->providerTypes);
    }

    public function test_request_validation(): void
    {
        $bad = [
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', 0),
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', -1),
            fn () => CompareProvidersRequest::forSendAmount('POUND', 'EUR', 10),
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', 10, ['sourceCountry' => 'GBR']),
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', 10, ['filter' => 'BEST']),
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', 10, ['numberOfProviders' => 0]),
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', 10, ['providerTypes' => ['moneytransferprovider']]),
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', 10, ['providerTypes' => []]),
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', 10, ['providers' => []]),
            fn () => CompareProvidersRequest::forSendAmount('GBP', 'EUR', 10, ['bogus' => true]),
        ];

        foreach ($bad as $call) {
            try {
                $call();
                self::fail('Expected a ValidationException.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function fixture(): string
    {
        return (string) file_get_contents(__DIR__.'/../../../Fixtures/wise/comparison_send.json');
    }
}
