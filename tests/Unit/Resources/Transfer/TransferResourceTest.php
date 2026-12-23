<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\Transfer;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Resources\Quote\Models\DeliveryEstimate;
use Sujip\Wise\Resources\Quote\Models\Fee;
use Sujip\Wise\Resources\Quote\Models\Quote;
use Sujip\Wise\Resources\Quote\Models\Rate;
use Sujip\Wise\Resources\RecipientAccount\Models\BankDetails;
use Sujip\Wise\Resources\RecipientAccount\Models\RecipientAccount;
use Sujip\Wise\Resources\Transfer\Enums\TransferStatus;
use Sujip\Wise\Resources\Transfer\Enums\TransferType;
use Sujip\Wise\Resources\Transfer\Requests\CreateTransferRequest;
use Sujip\Wise\Resources\Transfer\Requests\ListTransfersRequest;
use Sujip\Wise\Resources\Transfer\Requests\TransferRequirementsRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class TransferResourceTest extends TestCase
{
    public function test_creates_transfer_and_helper_states(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/transfer.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $quote = new Quote('101', 'USD', 'EUR', 100.0, 92.0, new Fee(1.0), new Rate(0.92), new DeliveryEstimate(null));
        $recipient = new RecipientAccount(2001, 123, 'Jane Doe', 'EUR', 'iban', new BankDetails([]), null);

        $transfer = $client->transfer()->create(CreateTransferRequest::from($quote, $recipient, 'ctx-1'));

        self::assertTrue($transfer->isCompleted());
        self::assertSame(TransferStatus::OutgoingPaymentSent, $transfer->statusEnum());
        self::assertSame('/v1/transfers', $transport->lastRequest()->getUri()->getPath());
        self::assertStringContainsString('"quoteUuid":"101"', (string) $transport->lastRequest()->getBody());
    }

    public function test_create_transfer_request_from_generates_customer_transaction_id_when_missing(): void
    {
        $quote = new Quote('quote-uuid-123', 'USD', 'EUR', 100.0, 92.0, new Fee(1.0), new Rate(0.92), new DeliveryEstimate(null));
        $recipient = new RecipientAccount(2001, 123, 'Jane Doe', 'EUR', 'iban', new BankDetails([]), null);

        $request = CreateTransferRequest::from($quote, $recipient);
        $payload = $request->toArray();

        self::assertSame('quote-uuid-123', $payload['quoteUuid']);
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            (string) $payload['customerTransactionId'],
        );
    }

    public function test_fetches_transfer_requirements(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '{"field":"value"}')]);
        $client = TestClientFactory::make($transport);

        $requirements = $client->transfer()->requirements(
            new TransferRequirementsRequest(['targetAccount' => 2001, 'quoteUuid' => 'quote-uuid-123']),
        );

        self::assertSame('value', $requirements->fields['field'] ?? null);
        self::assertSame('/v1/transfer-requirements', $transport->lastRequest()->getUri()->getPath());
        self::assertSame('POST', $transport->lastRequest()->getMethod());
    }

    public function test_hydrates_extended_transfer_fields(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/transfer_full.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $transfer = $client->transfer()->get(3002);

        self::assertSame('standard', $transfer->type);
        self::assertSame(TransferType::Standard, $transfer->typeEnum());
        self::assertSame('GBP', $transfer->sourceCurrency);
        self::assertSame(5.09, $transfer->sourceValue);
        self::assertSame('AUD', $transfer->targetCurrency);
        self::assertSame(10.0, $transfer->targetValue);
        self::assertSame(1.96633, $transfer->rate);
        self::assertSame('2026-12-23', $transfer->created?->format('Y-m-d'));
        self::assertFalse($transfer->hasActiveIssues);
        self::assertTrue($transfer->isPending());
    }

    public function test_lists_transfers_with_filters(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/transfer_list.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $transfers = $client->transfer()->list(new ListTransfersRequest(
            profileId: 123,
            status: 'incoming_payment_waiting,processing',
            sourceCurrency: 'gbp',
            limit: 5,
            offset: 0,
        ));

        self::assertCount(2, $transfers->all());
        self::assertSame(TransferType::ThirdParty, $transfers->all()[1]->typeEnum());
        self::assertSame('GET', $transport->lastRequest()->getMethod());
        self::assertSame('/v1/transfers', $transport->lastRequest()->getUri()->getPath());
        parse_str($transport->lastRequest()->getUri()->getQuery(), $query);
        self::assertSame([
            'profile' => '123',
            'status' => 'incoming_payment_waiting,processing',
            'sourceCurrency' => 'GBP',
            'limit' => '5',
            'offset' => '0',
        ], $query);
    }

    public function test_lists_transfers_without_filters(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '[]')]);
        $client = TestClientFactory::make($transport);

        self::assertSame([], $client->transfer()->list()->all());
        self::assertSame('', $transport->lastRequest()->getUri()->getQuery());
    }

    public function test_list_transfers_request_validation(): void
    {
        $this->expectException(\Sujip\Wise\Exceptions\ValidationException::class);
        new ListTransfersRequest(targetCurrency: 'euro');
    }

    public function test_cancels_transfer(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/transfer_cancelled.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $transfer = $client->transfer()->cancel(3002);

        self::assertTrue($transfer->isCancelled());
        self::assertSame('PUT', $transport->lastRequest()->getMethod());
        self::assertSame('/v1/transfers/3002/cancel', $transport->lastRequest()->getUri()->getPath());
    }

    public function test_fetches_delivery_estimate(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '{"estimatedDeliveryDate":"2026-12-23T07:22:42.000+0000","formattedEstimatedDeliveryDate":"in seconds"}')]);
        $client = TestClientFactory::make($transport);

        $estimate = $client->transfer()->deliveryEstimate(3002);

        self::assertSame('GET', $transport->lastRequest()->getMethod());
        self::assertSame('/v1/delivery-estimates/3002', $transport->lastRequest()->getUri()->getPath());
        self::assertSame('', $transport->lastRequest()->getUri()->getQuery());
        self::assertSame('2026-12-23 07:22:42', $estimate->estimatedDeliveryDate?->format('Y-m-d H:i:s'));
        self::assertSame('in seconds', $estimate->formattedEstimatedDeliveryDate);
    }

    public function test_delivery_estimate_sends_the_timezone(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '{}')]);
        $client = TestClientFactory::make($transport);

        $estimate = $client->transfer()->deliveryEstimate(3002, ' Australia/Sydney ');

        self::assertSame('timezone=Australia%2FSydney', $transport->lastRequest()->getUri()->getQuery());
        self::assertNull($estimate->estimatedDeliveryDate);
        self::assertSame('', $estimate->formattedEstimatedDeliveryDate);
    }

    public function test_lists_the_payments_that_funded_a_transfer(): void
    {
        $fixture = (string) file_get_contents(__DIR__.'/../../../Fixtures/wise/transfer_payments.json');
        $transport = new FakeTransport([Psr7Factory::response(200, $fixture)]);
        $client = TestClientFactory::make($transport);

        $payments = $client->transfer()->payments(2150302897);

        self::assertSame('GET', $transport->lastRequest()->getMethod());
        self::assertSame('/v1/transfers/2150302897/payments', $transport->lastRequest()->getUri()->getPath());
        self::assertCount(1, $payments);
        $payment = $payments->all()[0];
        self::assertSame(6700058, $payment->id);
        self::assertSame('BALANCE', $payment->method);
        self::assertNull($payment->pricingVariant);
        self::assertSame(11.23, $payment->amount);
        self::assertSame('USD', $payment->currency);
        self::assertSame('2026-12-23 09:02:40', $payment->timeCreated?->format('Y-m-d H:i:s'));
        self::assertSame('2026-12-23 09:02:40', $payment->timeUpdated?->format('Y-m-d H:i:s'));
    }

    public function test_payments_list_is_empty_before_the_transfer_is_funded(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '[]')]);
        $client = TestClientFactory::make($transport);

        self::assertCount(0, $client->transfer()->payments(2150302897));
    }
}
