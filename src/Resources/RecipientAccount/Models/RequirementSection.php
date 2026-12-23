<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

/**
 * A titled set of inputs inside an account requirement. Wise returns these in the `fields` array,
 * with the inputs themselves under `group`.
 */
final readonly class RequirementSection implements Hydratable
{
    /** @param  list<RequirementField>  $fields */
    public function __construct(public string $name, public array $fields) {}

    public static function fromArray(array $data): static
    {
        return new self(
            name: Cast::string($data, 'name', '') ?? '',
            fields: array_map(
                static fn (array $row): RequirementField => RequirementField::fromArray($row),
                Cast::list($data, 'group'),
            ),
        );
    }
}
