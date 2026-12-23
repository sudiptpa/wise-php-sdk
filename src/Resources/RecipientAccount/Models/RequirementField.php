<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class RequirementField implements Hydratable
{
    /**
     * @param  list<AllowedValue>|null  $valuesAllowed  Set for select and radio inputs, null for free text.
     * @param  array<string, mixed>|null  $validationAsync
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $type,
        public bool $required,
        public bool $refreshRequirementsOnChange,
        public ?string $displayFormat = null,
        public ?string $example = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        public ?string $validationRegexp = null,
        public ?array $validationAsync = null,
        public ?array $valuesAllowed = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $allowed = null;
        if (is_array($data['valuesAllowed'] ?? null)) {
            $allowed = array_map(
                static fn (array $row): AllowedValue => AllowedValue::fromArray($row),
                Cast::list($data, 'valuesAllowed'),
            );
        }

        $async = $data['validationAsync'] ?? null;

        return new self(
            key: Cast::string($data, 'key', '') ?? '',
            name: Cast::string($data, 'name', '') ?? '',
            type: Cast::string($data, 'type', '') ?? '',
            required: Cast::bool($data, 'required', false) ?? false,
            refreshRequirementsOnChange: Cast::bool($data, 'refreshRequirementsOnChange', false) ?? false,
            displayFormat: Cast::string($data, 'displayFormat'),
            example: Cast::string($data, 'example'),
            minLength: Cast::int($data, 'minLength'),
            maxLength: Cast::int($data, 'maxLength'),
            validationRegexp: Cast::string($data, 'validationRegexp'),
            validationAsync: is_array($async) ? $async : null,
            valuesAllowed: $allowed,
        );
    }

    public function allows(string $value): bool
    {
        if ($this->valuesAllowed === null) {
            return true;
        }

        foreach ($this->valuesAllowed as $allowed) {
            if ($allowed->key === $value) {
                return true;
            }
        }

        return false;
    }
}
