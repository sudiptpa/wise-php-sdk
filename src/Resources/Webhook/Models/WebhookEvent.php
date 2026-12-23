<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Webhook\Models;

use DateTimeImmutable;
use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

final readonly class WebhookEvent implements Hydratable
{
    /**
     * @param  array<string, mixed>  $data  The raw `data` object. Its fields depend on the event type and schema version.
     */
    public function __construct(
        public string $eventType,
        public ?string $sentAt,
        public ?string $subscriptionId = null,
        public ?string $schemaVersion = null,
        public ?int $resourceId = null,
        public ?string $resourceType = null,
        public ?int $profileId = null,
        public ?int $accountId = null,
        public ?string $currentState = null,
        public ?string $previousState = null,
        public ?DateTimeImmutable $occurredAt = null,
        public ?string $type = null,
        public array $data = [],
    ) {}

    public static function fromArray(array $data): static
    {
        $payload = Cast::object($data, 'data');
        $resource = Cast::object($payload, 'resource');

        return new self(
            eventType: Cast::string($data, 'event_type', Cast::string($data, 'type', '') ?? '') ?? '',
            sentAt: Cast::string($data, 'sent_at', Cast::string($data, 'created_at')),
            subscriptionId: Cast::string($data, 'subscription_id'),
            schemaVersion: Cast::string($data, 'schema_version'),
            resourceId: Cast::int($resource, 'id'),
            resourceType: Cast::string($resource, 'type'),
            profileId: Cast::int($resource, 'profile_id'),
            accountId: Cast::int($resource, 'account_id'),
            currentState: Cast::string($payload, 'current_state'),
            previousState: Cast::string($payload, 'previous_state'),
            occurredAt: Cast::dateTime($payload, 'occurred_at'),
            type: Cast::string($payload, 'type'),
            data: $payload,
        );
    }

    /**
     * The `sent_at` time as a Unix timestamp, for replay checks.
     */
    public function sentAtTimestamp(): ?int
    {
        if ($this->sentAt === null || $this->sentAt === '') {
            return null;
        }

        $time = strtotime($this->sentAt);

        return $time === false ? null : $time;
    }
}
