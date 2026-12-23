<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\BankAccountDetails;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Resources\BankAccountDetails\Requests\CreateBankDetailsRequest;
use Sujip\Wise\Resources\BankAccountDetails\Requests\CreateDetailsOrderRequest;
use Sujip\Wise\Resources\BankAccountDetails\Requests\MarkPaymentReturnRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class BankAccountDetailsResourceTest extends TestCase
{
    public function test_bank_account_details_operations(): void
    {
        $order = file_get_contents(__DIR__.'/../../../Fixtures/wise/bank_account_details_order.json');
        $created = file_get_contents(__DIR__.'/../../../Fixtures/wise/bank_account_details_order_created.json');
        $detail = file_get_contents(__DIR__.'/../../../Fixtures/wise/bank_account_detail.json');
        $detailsList = file_get_contents(__DIR__.'/../../../Fixtures/wise/bank_account_details_list.json');
        $paymentReturn = file_get_contents(__DIR__.'/../../../Fixtures/wise/payment_return.json');

        $transport = new FakeTransport([
            Psr7Factory::response(200, (string) $created),
            Psr7Factory::response(200, (string) $detail),
            Psr7Factory::response(200, (string) $detailsList),
            Psr7Factory::response(200, '['.(string) $order.']'),
            Psr7Factory::response(200, (string) $paymentReturn),
        ]);
        $client = TestClientFactory::make($transport);

        $createdOrder = $client->bankAccountDetails()->createOrder(123, new CreateDetailsOrderRequest(['currency' => 'EUR']));
        self::assertNull($createdOrder->id);
        self::assertSame('PENDING_USER', $createdOrder->status);
        self::assertSame('USD', $createdOrder->currency);
        self::assertSame('/v1/profiles/123/account-details-orders', $transport->requests()[0]->getUri()->getPath());

        $createdDetails = $client->bankAccountDetails()->createBankDetails(123, new CreateBankDetailsRequest(['currency' => 'EUR']));
        self::assertSame(9901, $createdDetails->id);
        self::assertSame('/v3/profiles/123/bank-details', $transport->requests()[1]->getUri()->getPath());

        $details = $client->bankAccountDetails()->list(123);
        self::assertCount(2, $details->all());
        self::assertSame('EUR', $details->all()[0]->currency);
        self::assertSame(9901, $details->all()[0]->id);
        self::assertNull($details->all()[1]->id);
        self::assertSame('AUD', $details->all()[1]->currency);
        self::assertSame('/v1/profiles/123/account-details', $transport->requests()[2]->getUri()->getPath());

        $orders = $client->bankAccountDetails()->listOrders(123);
        self::assertCount(1, $orders->all());
        self::assertSame('4f1d2c3b-5a6e-4f70-8a91-0b2c3d4e5f60', $orders->all()[0]->id);
        self::assertSame(4401, $orders->all()[0]->balanceId);
        self::assertSame('/v3/profiles/123/account-details-orders', $transport->requests()[3]->getUri()->getPath());

        $returned = $client->bankAccountDetails()->markPaymentReturn(123, 654, new MarkPaymentReturnRequest(['reason' => 'TEST']));
        self::assertSame('returned', $returned->state);
        self::assertSame('/v1/profiles/123/account-details/payments/654/returns', $transport->requests()[4]->getUri()->getPath());
    }

    public function test_list_orders_sends_currency_query(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '[]')]);
        $client = TestClientFactory::make($transport);

        $client->bankAccountDetails()->listOrders(123, 'eur');

        self::assertSame('/v3/profiles/123/account-details-orders', $transport->lastRequest()->getUri()->getPath());
        self::assertSame('currency=EUR', $transport->lastRequest()->getUri()->getQuery());
    }

    public function test_list_orders_rejects_invalid_currency(): void
    {
        $client = TestClientFactory::make(new FakeTransport([]));

        $this->expectException(\Sujip\Wise\Exceptions\ValidationException::class);
        $client->bankAccountDetails()->listOrders(123, 'euro');
    }

    public function test_gets_account_details_by_id(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/account_details_gb.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $details = $client->bankAccountDetails()->get(12345678);

        self::assertSame(12345678, $details->id);
        self::assertSame('GB', $details->country);
        self::assertTrue($details->isActive());
        self::assertSame('000000', $details->accountIdentification['gbAccountIdentification']['sortCode']);
        self::assertSame('GET', $transport->lastRequest()->getMethod());
        self::assertSame('/2026Q4/balances/account-details/12345678', $transport->lastRequest()->getUri()->getPath());
    }

    public function test_gets_us_account_details(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/account_details_us.json');
        $client = TestClientFactory::make(new FakeTransport([Psr7Factory::response(200, (string) $fixture)]));

        $details = $client->bankAccountDetails()->get(12345679);

        self::assertSame('US', $details->country);
        self::assertSame(['usAccountIdentification'], array_keys($details->accountIdentification));
        self::assertSame('000000000', $details->accountIdentification['usAccountIdentification']['routingNumber']);
        self::assertSame('NY', $details->accountIdentification['usAccountIdentification']['institutionAddress']['countrySubDivision']);
    }

    public function test_gets_be_account_details(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/account_details_be.json');
        $client = TestClientFactory::make(new FakeTransport([Psr7Factory::response(200, (string) $fixture)]));

        $details = $client->bankAccountDetails()->get(12345680);

        self::assertSame('BE', $details->country);
        self::assertSame(['beAccountIdentification'], array_keys($details->accountIdentification));
        self::assertSame('BE00000000000000', $details->accountIdentification['beAccountIdentification']['iban']);
    }
}
