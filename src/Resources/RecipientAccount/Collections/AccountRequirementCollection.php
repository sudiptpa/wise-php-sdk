<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Collections;

use Sujip\Wise\Resources\RecipientAccount\Models\AccountRequirement;
use Sujip\Wise\Support\Collection;

/**
 * @extends Collection<AccountRequirement>
 */
final class AccountRequirementCollection extends Collection
{
    public function ofType(string $type): ?AccountRequirement
    {
        foreach ($this->all() as $requirement) {
            if ($requirement->type === $type) {
                return $requirement;
            }
        }

        return null;
    }
}
