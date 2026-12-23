<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class RecipientCompatibility implements Hydratable
{
    public function __construct(
        public int $accountId,
        public string $quoteId,
        public ?ConfirmationResult $confirmations,
    ) {}

    public static function fromArray(array $data): static
    {
        $confirmations = Cast::object($data, 'confirmations');

        return new self(
            accountId: Cast::int($data, 'accountId', 0) ?? 0,
            quoteId: Cast::string($data, 'quoteId', '') ?? '',
            confirmations: $confirmations === [] ? null : ConfirmationResult::fromArray($confirmations),
        );
    }
}
