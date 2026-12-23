<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Balance;

use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\Balance\Collections\BalanceCollection;
use Sujip\Wise\Resources\Balance\Models\Balance;
use Sujip\Wise\Resources\Balance\Models\BalanceCapacity;
use Sujip\Wise\Resources\Balance\Models\BalanceMovement;
use Sujip\Wise\Resources\Balance\Models\ExcessMoneyAccount;
use Sujip\Wise\Resources\Balance\Models\TotalFunds;
use Sujip\Wise\Resources\Balance\Requests\AddExcessMoneyAccountRequest;
use Sujip\Wise\Resources\Balance\Requests\CreateBalanceMovementRequest;
use Sujip\Wise\Resources\Balance\Requests\CreateBalanceRequest;
use Sujip\Wise\Resources\Resource;
use Sujip\Wise\Support\Uuid;

final class BalanceResource extends Resource
{
    /**
     * @param  string|null  $idempotenceKey  a UUID that Wise uses to spot a retried request. A new one is generated when it is left out. Pass the same value again when you retry a failed call.
     */
    public function create(int $profileId, CreateBalanceRequest $request, ?string $idempotenceKey = null): Balance
    {
        $payload = $this->client->request(
            'POST',
            "/v4/profiles/{$profileId}/balances",
            body: $request->toArray(),
            headers: ['X-idempotence-uuid' => $this->idempotenceKey($idempotenceKey)],
        );

        return Balance::fromArray($payload);
    }

    /**
     * @param  string|null  $types  comma separated balance types, `STANDARD` and `SAVINGS`. Wise requires this, so `STANDARD` is used when it is left out.
     */
    public function list(int $profileId, ?string $types = null): BalanceCollection
    {
        $types = $types === null || trim($types) === '' ? 'STANDARD' : trim($types);
        $payload = $this->client->request('GET', "/v4/profiles/{$profileId}/balances", query: ['types' => $types]);
        $items = [];
        foreach ($payload as $item) {
            if (is_array($item)) {
                $items[] = Balance::fromArray($item);
            }
        }

        return new BalanceCollection($items);
    }

    public function get(int $profileId, int $balanceId): Balance
    {
        $payload = $this->client->request('GET', "/v4/profiles/{$profileId}/balances/{$balanceId}");

        return Balance::fromArray($payload);
    }

    public function close(int $profileId, int $balanceId): Balance
    {
        $payload = $this->client->request('DELETE', "/v4/profiles/{$profileId}/balances/{$balanceId}");

        return Balance::fromArray($payload);
    }

    /**
     * @param  string|null  $idempotenceKey  a UUID that Wise uses to spot a retried request. A new one is generated when it is left out. Pass the same value again when you retry a failed call.
     */
    public function move(int $profileId, CreateBalanceMovementRequest $request, ?string $idempotenceKey = null): BalanceMovement
    {
        $payload = $this->client->request(
            'POST',
            "/v2/profiles/{$profileId}/balance-movements",
            body: $request->toArray(),
            headers: ['X-idempotence-uuid' => $this->idempotenceKey($idempotenceKey)],
        );

        return BalanceMovement::fromArray($payload);
    }

    /**
     * Wise requires the currency. Leaving it out is deprecated and the request is rejected by the API.
     */
    public function capacity(int $profileId, ?string $currency = null): BalanceCapacity
    {
        $payload = $this->client->request(
            'GET',
            "/v1/profiles/{$profileId}/balance-capacity",
            query: ['currency' => $this->normalizeOptionalCurrency($currency)],
        );

        return BalanceCapacity::fromArray($payload);
    }

    public function addExcessMoneyAccount(int $profileId, AddExcessMoneyAccountRequest $request): ExcessMoneyAccount
    {
        $payload = $this->client->request('POST', "/v1/profiles/{$profileId}/excess-money-account", body: $request->toArray());

        return ExcessMoneyAccount::fromArray($payload);
    }

    public function totalFunds(int $profileId, string $currency): TotalFunds
    {
        if (preg_match('/^[A-Z]{3}$/i', $currency) !== 1) {
            throw new ValidationException('currency must be a valid 3-letter currency code.');
        }

        $normalizedCurrency = strtoupper($currency);
        $payload = $this->client->request('GET', "/v1/profiles/{$profileId}/total-funds/{$normalizedCurrency}");

        return TotalFunds::fromArray($payload);
    }

    private function normalizeOptionalCurrency(?string $currency): ?string
    {
        if ($currency === null) {
            return null;
        }

        if (preg_match('/^[A-Z]{3}$/i', $currency) !== 1) {
            throw new ValidationException('currency must be a valid 3-letter currency code.');
        }

        return strtoupper($currency);
    }

    private function idempotenceKey(?string $key): string
    {
        if ($key === null) {
            return Uuid::v4();
        }

        if (! Uuid::isValid($key)) {
            throw new ValidationException('idempotenceKey must be a UUID.');
        }

        return $key;
    }
}
