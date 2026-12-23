<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Comparison\Models;

use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class ProviderComparison implements Hydratable
{
    /**
     * @param  string  $amountType  `SEND` or `RECIPIENT_GETS`
     * @param  list<string>  $providerTypes
     * @param  list<ComparisonProvider>  $providers
     */
    public function __construct(
        public string $sourceCurrency,
        public string $targetCurrency,
        public ?string $sourceCountry,
        public ?string $targetCountry,
        public ?string $providerCountry,
        public float $amount,
        public string $amountType,
        public array $providerTypes,
        public array $providers,
    ) {}

    public static function fromArray(array $data): static
    {
        $providers = [];
        foreach (Cast::list($data, 'providers') as $provider) {
            $providers[] = ComparisonProvider::fromArray($provider);
        }

        $types = [];
        foreach ((array) ($data['providerTypes'] ?? []) as $type) {
            if (is_string($type)) {
                $types[] = $type;
            }
        }

        return new self(
            sourceCurrency: strtoupper(Cast::string($data, 'sourceCurrency', '') ?? ''),
            targetCurrency: strtoupper(Cast::string($data, 'targetCurrency', '') ?? ''),
            sourceCountry: Cast::string($data, 'sourceCountry'),
            targetCountry: Cast::string($data, 'targetCountry'),
            providerCountry: Cast::string($data, 'providerCountry'),
            amount: Cast::float($data, 'amount', 0.0) ?? 0.0,
            amountType: Cast::string($data, 'amountType', '') ?? '',
            providerTypes: $types,
            providers: $providers,
        );
    }

    public function provider(string $alias): ?ComparisonProvider
    {
        foreach ($this->providers as $provider) {
            if ($provider->alias === $alias) {
                return $provider;
            }
        }

        return null;
    }
}
