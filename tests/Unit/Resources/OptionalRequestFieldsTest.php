<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\BalanceStatement\Requests\GetBalanceStatementRequest;
use Sujip\Wise\Resources\Comparison\Requests\CompareProvidersRequest;
use Sujip\Wise\Resources\Quote\Requests\CreateAuthenticatedQuoteRequest;
use Sujip\Wise\Resources\RecipientAccount\Requests\CreateRecipientAccountRequest;

final class OptionalRequestFieldsTest extends TestCase
{
    public function test_recipient_request_sends_owned_by_customer_only_when_set(): void
    {
        $details = ['legalType' => 'PRIVATE', 'IBAN' => 'DE89370400440532013000'];

        $plain = (new CreateRecipientAccountRequest(1, 'Jane Doe', 'eur', 'iban', $details))->toArray();
        $own = (new CreateRecipientAccountRequest(1, 'Jane Doe', 'eur', 'iban', $details, true))->toArray();

        self::assertArrayNotHasKey('ownedByCustomer', $plain);
        self::assertTrue($own['ownedByCustomer']);
    }

    public function test_authenticated_quote_sends_recipient_and_pay_methods(): void
    {
        $request = new CreateAuthenticatedQuoteRequest('usd', 'eur', null, 25.0, 99, 'BANK_TRANSFER', 'BANK_TRANSFER', ['transferNature' => 'X']);

        self::assertSame([
            'sourceCurrency' => 'USD',
            'targetCurrency' => 'EUR',
            'targetAmount' => 25.0,
            'targetAccount' => 99,
            'payOut' => 'BANK_TRANSFER',
            'preferredPayIn' => 'BANK_TRANSFER',
            'paymentMetadata' => ['transferNature' => 'X'],
        ], $request->toArray());
    }

    public function test_authenticated_quote_rejects_bad_optional_values(): void
    {
        $this->expectException(ValidationException::class);
        new CreateAuthenticatedQuoteRequest('USD', 'EUR', null, 25.0, 0);
    }

    public function test_statement_request_sends_locale(): void
    {
        $query = (new GetBalanceStatementRequest(new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-02'), 'COMPACT', 'usd', 'de'))->toQuery();

        self::assertSame('de', $query['statementLocale']);
        self::assertSame('USD', $query['currency']);
    }

    public function test_comparison_request_sends_pay_in_and_wise_quote_values(): void
    {
        $query = CompareProvidersRequest::forSendAmount('GBP', 'EUR', 100.0, [
            'payInMethod' => 'BANK_TRANSFER',
            'midMarketRate' => 1.15,
            'wiseFee' => 1.2,
            'wiseEstimatedDelivery' => '2026-12-24T08:00:00Z',
            'wiseQuoteCreatedTime' => '2026-12-23T08:00:00Z',
        ])->toQuery();

        self::assertSame('BANK_TRANSFER', $query['payInMethod']);
        self::assertSame(1.15, $query['midMarketRate']);
        self::assertSame(1.2, $query['wiseFee']);
        self::assertSame('2026-12-24T08:00:00Z', $query['wiseEstimatedDelivery']);
        self::assertSame('2026-12-23T08:00:00Z', $query['wiseQuoteCreatedTime']);
    }
}
