<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class RecipientListPage implements Hydratable
{
    /**
     * @param  list<RecipientListItem>  $items
     */
    public function __construct(
        public array $items,
        public ?int $seekPositionForNext,
        public int $size,
    ) {}

    public static function fromArray(array $data): static
    {
        $items = [];
        foreach (Cast::list($data, 'content') as $item) {
            $items[] = RecipientListItem::fromArray($item);
        }

        return new self(
            items: $items,
            seekPositionForNext: Cast::int($data, 'seekPositionForNext'),
            size: Cast::int($data, 'size', 0) ?? 0,
        );
    }

    public function hasMore(): bool
    {
        return $this->seekPositionForNext !== null;
    }
}
