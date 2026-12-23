<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Comparison\Models;

use DateTimeImmutable;
use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class ComparisonQuote implements Hydratable
{
    /**
     * @param  string|null  $deliveryMin  fastest estimate as an ISO 8601 duration, for example `PT1S`
     * @param  string|null  $deliveryMax  slowest estimate as an ISO 8601 duration
     */
    public function __construct(
        public float $rate,
        public float $fee,
        public float $markup,
        public ?float $sendAmount,
        public ?float $receivedAmount,
        public bool $isConsideredMidMarketRate,
        public ?DateTimeImmutable $dateCollected,
        public ?string $sourceCountry,
        public ?string $targetCountry,
        public ?string $deliveryMin,
        public ?string $deliveryMax,
        public bool $providerGivesDeliveryEstimate,
    ) {}

    public static function fromArray(array $data): static
    {
        $estimation = Cast::object($data, 'deliveryEstimation');
        $duration = Cast::object($estimation, 'duration');

        return new self(
            rate: Cast::float($data, 'rate', 0.0) ?? 0.0,
            fee: Cast::float($data, 'fee', 0.0) ?? 0.0,
            markup: Cast::float($data, 'markup', 0.0) ?? 0.0,
            sendAmount: Cast::float($data, 'sendAmount'),
            receivedAmount: Cast::float($data, 'receivedAmount'),
            isConsideredMidMarketRate: Cast::bool($data, 'isConsideredMidMarketRate', false) ?? false,
            dateCollected: Cast::dateTime($data, 'dateCollected'),
            sourceCountry: Cast::string($data, 'sourceCountry'),
            targetCountry: Cast::string($data, 'targetCountry'),
            deliveryMin: Cast::string($duration, 'min'),
            deliveryMax: Cast::string($duration, 'max'),
            providerGivesDeliveryEstimate: Cast::bool($estimation, 'providerGivesEstimate', false) ?? false,
        );
    }
}
