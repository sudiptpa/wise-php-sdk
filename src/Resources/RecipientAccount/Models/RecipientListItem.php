<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class RecipientListItem implements Hydratable
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public int $id,
        public int $creatorId,
        public int $profileId,
        public string $fullName,
        public string $currency,
        public string $country,
        public string $type,
        public string $legalEntityType,
        public bool $active,
        public bool $ownedByCustomer,
        public string $accountSummary,
        public string $longAccountSummary,
        public array $details,
    ) {}

    public static function fromArray(array $data): static
    {
        $name = Cast::object($data, 'name');

        return new self(
            id: Cast::int($data, 'id', 0) ?? 0,
            creatorId: Cast::int($data, 'creatorId', 0) ?? 0,
            profileId: Cast::int($data, 'profileId', 0) ?? 0,
            fullName: Cast::string($name, 'fullName', '') ?? '',
            currency: Cast::string($data, 'currency', '') ?? '',
            country: Cast::string($data, 'country', '') ?? '',
            type: Cast::string($data, 'type', '') ?? '',
            legalEntityType: Cast::string($data, 'legalEntityType', '') ?? '',
            active: Cast::bool($data, 'active', true) ?? true,
            ownedByCustomer: Cast::bool($data, 'ownedByCustomer', false) ?? false,
            accountSummary: Cast::string($data, 'accountSummary', '') ?? '',
            longAccountSummary: Cast::string($data, 'longAccountSummary', '') ?? '',
            details: Cast::object($data, 'details'),
        );
    }
}
