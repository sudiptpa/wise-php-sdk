<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\BankAccountDetails\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class BankAccountDetailsOrder implements Hydratable
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public ?string $id,
        public ?string $status,
        public array $raw,
        public ?string $currency = null,
        public ?int $balanceId = null,
        public ?int $accountDetailsId = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: Cast::string($data, 'id'),
            status: Cast::string($data, 'status'),
            raw: $data,
            currency: Cast::string($data, 'currency'),
            balanceId: Cast::int($data, 'balanceId'),
            accountDetailsId: Cast::int($data, 'accountDetailsId'),
        );
    }
}
