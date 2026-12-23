<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\BankAccountDetails\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class AccountDetails implements Hydratable
{
    /**
     * @param  array<string, mixed>  $accountIdentification  Keyed by scheme, for example `gbAccountIdentification`.
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public ?int $id,
        public ?int $profileId,
        public ?string $state,
        public ?string $accountHolderName,
        public ?string $country,
        public array $accountIdentification,
        public array $raw,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: Cast::int($data, 'id'),
            profileId: Cast::int($data, 'profileId'),
            state: Cast::string($data, 'state'),
            accountHolderName: Cast::string($data, 'accountHolderName'),
            country: Cast::string($data, 'country'),
            accountIdentification: Cast::object($data, 'accountIdentification'),
            raw: $data,
        );
    }

    public function isActive(): bool
    {
        return $this->state === 'ACTIVE';
    }
}
