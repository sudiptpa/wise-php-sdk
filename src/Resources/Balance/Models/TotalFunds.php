<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Balance\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class TotalFunds implements Hydratable
{
    /**
     * @param  list<Money>  $overdraftAvailableByCurrency
     */
    public function __construct(
        public Money $totalWorth,
        public Money $totalAvailable,
        public Money $totalCash,
        public ?Money $overdraftAvailable,
        public ?Money $overdraftLimit,
        public ?Money $overdraftUsed,
        public array $overdraftAvailableByCurrency,
    ) {}

    public static function fromArray(array $data): static
    {
        $overdraft = Cast::object($data, 'overdraft');

        $overdraftAvailableByCurrency = [];
        $byCurrency = Cast::list($overdraft, 'availableByCurrency') ?: Cast::list($data, 'overdraftAvailableByCurrency');
        foreach ($byCurrency as $item) {
            $overdraftAvailableByCurrency[] = Money::fromArray($item);
        }

        return new self(
            totalWorth: Money::fromArray(Cast::object($data, 'totalWorth')),
            totalAvailable: Money::fromArray(Cast::object($data, 'totalAvailable')),
            totalCash: Money::fromArray(Cast::object($data, 'totalCash')),
            overdraftAvailable: self::money($overdraft, 'available') ?? self::money($data, 'overdraftAvailable'),
            overdraftLimit: self::money($overdraft, 'limit') ?? self::money($data, 'overdraftLimit'),
            overdraftUsed: self::money($overdraft, 'used') ?? self::money($data, 'overdraftUsed'),
            overdraftAvailableByCurrency: $overdraftAvailableByCurrency,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function money(array $data, string $key): ?Money
    {
        $value = Cast::object($data, $key);

        return $value === [] ? null : Money::fromArray($value);
    }
}
