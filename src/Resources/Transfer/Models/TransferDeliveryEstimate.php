<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Transfer\Models;

use DateTimeImmutable;
use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class TransferDeliveryEstimate implements Hydratable
{
    public function __construct(
        public ?DateTimeImmutable $estimatedDeliveryDate,
        public string $formattedEstimatedDeliveryDate,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            estimatedDeliveryDate: Cast::dateTime($data, 'estimatedDeliveryDate'),
            formattedEstimatedDeliveryDate: Cast::string($data, 'formattedEstimatedDeliveryDate', '') ?? '',
        );
    }
}
