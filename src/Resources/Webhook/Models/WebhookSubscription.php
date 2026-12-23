<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Webhook\Models;

use DateTimeImmutable;
use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class WebhookSubscription implements Hydratable
{
    public function __construct(
        public string $id,
        public string $name,
        public string $url,
        public ?string $triggerOn = null,
        public ?string $deliveryVersion = null,
        public ?bool $enabled = null,
        public ?DateTimeImmutable $createdAt = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $delivery = Cast::object($data, 'delivery');
        $id = $data['id'] ?? '';

        return new self(
            id: is_scalar($id) ? (string) $id : '',
            name: Cast::string($data, 'name', '') ?? '',
            url: Cast::string($delivery, 'url') ?? Cast::string($data, 'url', '') ?? '',
            triggerOn: Cast::string($data, 'trigger_on'),
            deliveryVersion: Cast::string($delivery, 'version'),
            enabled: Cast::bool($data, 'enabled'),
            createdAt: Cast::dateTime($data, 'created_at'),
        );
    }
}
