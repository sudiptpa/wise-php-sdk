<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\Balance;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\Balance\Requests\AddExcessMoneyAccountRequest;
use Sujip\Wise\Resources\Balance\Requests\CreateBalanceMovementRequest;
use Sujip\Wise\Resources\Balance\Requests\CreateBalanceRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class BalanceResourceTest extends TestCase
{
    public function test_create_list_get_and_close_balance(): void
    {
        $balance = file_get_contents(__DIR__.'/../../../Fixtures/wise/balance.json');
        $list = file_get_contents(__DIR__.'/../../../Fixtures/wise/balance_list.json');

        $transport = new FakeTransport([
            Psr7Factory::response(200, (string) $balance),
            Psr7Factory::response(200, (string) $list),
            Psr7Factory::response(200, (string) $balance),
            Psr7Factory::response(200, (string) $balance),
        ]);
        $client = TestClientFactory::make($transport);

        $created = $client->balance()->create(123, new CreateBalanceRequest(['currency' => 'EUR']));
        self::assertSame(501, $created->id);
        self::assertSame('/v4/profiles/123/balances', $transport->requests()[0]->getUri()->getPath());

        $balances = $client->balance()->list(123, 'STANDARD');
        self::assertCount(2, $balances->all());
        self::assertStringContainsString('types=STANDARD', $transport->requests()[1]->getUri()->getQuery());

        $single = $client->balance()->get(123, 501);
        self::assertSame(501, $single->id);
        self::assertSame('/v4/profiles/123/balances/501', $transport->requests()[2]->getUri()->getPath());

        $closed = $client->balance()->close(123, 501);
        self::assertSame(501, $closed->id);
        self::assertSame('DELETE', $transport->requests()[3]->getMethod());
    }

    public function test_balance_related_operations(): void
    {
        $movement = file_get_contents(__DIR__.'/../../../Fixtures/wise/balance_movement.json');
        $capacity = file_get_contents(__DIR__.'/../../../Fixtures/wise/balance_capacity.json');
        $excess = file_get_contents(__DIR__.'/../../../Fixtures/wise/excess_money_account.json');
        $totalFunds = file_get_contents(__DIR__.'/../../../Fixtures/wise/total_funds.json');

        $transport = new FakeTransport([
            Psr7Factory::response(200, (string) $movement),
            Psr7Factory::response(200, (string) $capacity),
            Psr7Factory::response(200, (string) $excess),
            Psr7Factory::response(200, (string) $totalFunds),
        ]);
        $client = TestClientFactory::make($transport);

        $resultMovement = $client->balance()->move(123, new CreateBalanceMovementRequest([
            'sourceBalanceId' => 501,
            'targetBalanceId' => 502,
            'amount' => ['value' => 5, 'currency' => 'EUR'],
        ]));
        self::assertSame('bm_1001', $resultMovement->id);
        self::assertSame('/v2/profiles/123/balance-movements', $transport->requests()[0]->getUri()->getPath());

        $resultCapacity = $client->balance()->capacity(123);
        self::assertTrue($resultCapacity->hasLimit);
        self::assertNotNull($resultCapacity->depositLimit);
        self::assertSame(5000.0, $resultCapacity->depositLimit->value);
        self::assertSame('GBP', $resultCapacity->depositLimit->currency);
        self::assertSame('/v1/profiles/123/balance-capacity', $transport->requests()[1]->getUri()->getPath());

        $resultExcess = $client->balance()->addExcessMoneyAccount(123, new AddExcessMoneyAccountRequest(['accountId' => 2001]));
        self::assertSame(2001, $resultExcess->accountId);
        self::assertSame('/v1/profiles/123/excess-money-account', $transport->requests()[2]->getUri()->getPath());

        $resultTotalFunds = $client->balance()->totalFunds(123, 'usd');
        self::assertSame(1000.0, $resultTotalFunds->totalWorth->value);
        self::assertSame('USD', $resultTotalFunds->totalWorth->currency);
        self::assertSame(50.0, $resultTotalFunds->overdraftAvailable?->value);
        self::assertSame(100.0, $resultTotalFunds->overdraftLimit?->value);
        self::assertSame(10.0, $resultTotalFunds->overdraftUsed?->value);
        self::assertCount(1, $resultTotalFunds->overdraftAvailableByCurrency);
        self::assertSame('/v1/profiles/123/total-funds/USD', $transport->requests()[3]->getUri()->getPath());
    }

    public function test_capacity_sends_currency_query(): void
    {
        $capacity = file_get_contents(__DIR__.'/../../../Fixtures/wise/balance_capacity.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $capacity)]);
        $client = TestClientFactory::make($transport);

        $client->balance()->capacity(123, 'gbp');

        self::assertSame('/v1/profiles/123/balance-capacity', $transport->lastRequest()->getUri()->getPath());
        self::assertSame('currency=GBP', $transport->lastRequest()->getUri()->getQuery());
    }

    public function test_capacity_rejects_invalid_currency(): void
    {
        $client = TestClientFactory::make(new FakeTransport([]));

        $this->expectException(\Sujip\Wise\Exceptions\ValidationException::class);
        $client->balance()->capacity(123, 'pound');
    }

    public function test_create_and_move_send_an_idempotence_key(): void
    {
        $balance = (string) file_get_contents(__DIR__.'/../../../Fixtures/wise/balance.json');
        $movement = (string) file_get_contents(__DIR__.'/../../../Fixtures/wise/balance_movement.json');
        $transport = new FakeTransport([
            Psr7Factory::response(200, $balance),
            Psr7Factory::response(200, $balance),
            Psr7Factory::response(200, $movement),
        ]);
        $client = TestClientFactory::make($transport);
        $key = '8f14e45f-ceea-4672-9a1c-0e2d6b1a5c11';

        $client->balance()->create(123, new CreateBalanceRequest(['currency' => 'EUR']));
        $generated = $transport->requests()[0]->getHeaderLine('X-idempotence-uuid');
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $generated);

        $client->balance()->create(123, new CreateBalanceRequest(['currency' => 'EUR']), $key);
        self::assertSame($key, $transport->requests()[1]->getHeaderLine('X-idempotence-uuid'));

        $client->balance()->move(123, new CreateBalanceMovementRequest(['sourceBalanceId' => 501, 'targetBalanceId' => 502, 'amount' => ['value' => 5, 'currency' => 'EUR']]), $key);
        self::assertSame($key, $transport->requests()[2]->getHeaderLine('X-idempotence-uuid'));
    }

    public function test_rejects_an_idempotence_key_that_is_not_a_uuid(): void
    {
        $client = TestClientFactory::make(new FakeTransport([]));

        $this->expectException(ValidationException::class);
        $client->balance()->create(123, new CreateBalanceRequest(['currency' => 'EUR']), 'not-a-uuid');
    }

    public function test_list_asks_for_standard_balances_when_no_type_is_given(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '[]'), Psr7Factory::response(200, '[]')]);
        $client = TestClientFactory::make($transport);

        $client->balance()->list(123);
        self::assertSame('types=STANDARD', $transport->requests()[0]->getUri()->getQuery());

        $client->balance()->list(123, 'STANDARD,SAVINGS');
        self::assertSame('types=STANDARD%2CSAVINGS', $transport->requests()[1]->getUri()->getQuery());
    }
}
