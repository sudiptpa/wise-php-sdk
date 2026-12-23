<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Comparison\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class ComparisonProvider implements Hydratable
{
    /**
     * @param  list<ComparisonQuote>  $quotes
     * @param  array<string, mixed>  $logos  logo urls as Wise returns them
     */
    public function __construct(
        public int $id,
        public string $alias,
        public string $name,
        public string $type,
        public bool $partner,
        public array $logos,
        public array $quotes,
    ) {}

    public static function fromArray(array $data): static
    {
        $quotes = [];
        foreach (Cast::list($data, 'quotes') as $quote) {
            $quotes[] = ComparisonQuote::fromArray($quote);
        }

        return new self(
            id: Cast::int($data, 'id', 0) ?? 0,
            alias: Cast::string($data, 'alias', '') ?? '',
            name: Cast::string($data, 'name', '') ?? '',
            type: Cast::string($data, 'type', '') ?? '',
            partner: Cast::bool($data, 'partner', false) ?? false,
            logos: Cast::object($data, 'logos'),
            quotes: $quotes,
        );
    }
}
