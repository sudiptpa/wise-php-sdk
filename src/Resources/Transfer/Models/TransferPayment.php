<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Transfer\Models;

use DateTimeImmutable;
use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

/**
 * A completed payment that funded a transfer. Most transfers have one.
 *
 * `amount` and `currency` are the transfer source amount and currency.
 */
final readonly class TransferPayment implements Hydratable
{
    public function __construct(
        public int $id,
        public string $method,
        public ?string $pricingVariant,
        public float $amount,
        public string $currency,
        public ?DateTimeImmutable $timeCreated,
        public ?DateTimeImmutable $timeUpdated,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: Cast::int($data, 'id', 0) ?? 0,
            method: Cast::string($data, 'method', '') ?? '',
            pricingVariant: Cast::string($data, 'pricingVariant'),
            amount: Cast::float($data, 'amount', 0.0) ?? 0.0,
            currency: Cast::string($data, 'currency', '') ?? '',
            timeCreated: Cast::dateTime($data, 'timeCreated'),
            timeUpdated: Cast::dateTime($data, 'timeUpdated'),
        );
    }
}
