<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

/**
 * One recipient account type that is available for a route, with the inputs it needs.
 */
final readonly class AccountRequirement implements Hydratable
{
    /** @param  list<RequirementSection>  $sections */
    public function __construct(
        public string $type,
        public string $title,
        public ?string $usageInfo,
        public array $sections,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            type: Cast::string($data, 'type', '') ?? '',
            title: Cast::string($data, 'title', '') ?? '',
            usageInfo: Cast::string($data, 'usageInfo'),
            sections: array_map(
                static fn (array $row): RequirementSection => RequirementSection::fromArray($row),
                Cast::list($data, 'fields'),
            ),
        );
    }

    /** @return list<RequirementField> */
    public function fields(): array
    {
        $all = [];
        foreach ($this->sections as $section) {
            foreach ($section->fields as $field) {
                $all[] = $field;
            }
        }

        return $all;
    }

    public function field(string $key): ?RequirementField
    {
        foreach ($this->fields() as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }

    /** @return list<string> */
    public function requiredKeys(): array
    {
        return array_values(array_map(
            static fn (RequirementField $f): string => $f->key,
            array_filter($this->fields(), static fn (RequirementField $f): bool => $f->required),
        ));
    }

    /**
     * Keys whose value change means the requirements must be fetched again.
     *
     * @return list<string>
     */
    public function refreshKeys(): array
    {
        return array_values(array_map(
            static fn (RequirementField $f): string => $f->key,
            array_filter($this->fields(), static fn (RequirementField $f): bool => $f->refreshRequirementsOnChange),
        ));
    }
}
