<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\Webhook;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Resources\Webhook\Models\WebhookEvent;

final class WebhookEventTest extends TestCase
{
    public function test_hydrates_a_transfer_state_change_event(): void
    {
        $event = WebhookEvent::fromArray($this->fixture('webhook_event_transfer_state_change'));

        self::assertSame('transfers#state-change', $event->eventType);
        self::assertSame('4.0.0', $event->schemaVersion);
        self::assertSame('3072d9f9-5f4e-4985-a8c8-da0ede681f3b', $event->subscriptionId);
        self::assertSame(3002, $event->resourceId);
        self::assertSame('transfer', $event->resourceType);
        self::assertSame(123, $event->profileId);
        self::assertSame(2001, $event->accountId);
        self::assertSame('incoming_payment_waiting', $event->currentState);
        self::assertNull($event->previousState);
        self::assertSame('2026-12-23', $event->occurredAt?->format('Y-m-d'));
        self::assertNull($event->type);
        self::assertSame('2026-12-23T06:57:48.766Z', $event->sentAt);
    }

    public function test_reads_the_type_added_in_schema_4_1_0(): void
    {
        $event = WebhookEvent::fromArray($this->fixture('webhook_event_transfer_state_change_v4_1_0'));

        self::assertSame('4.1.0', $event->schemaVersion);
        self::assertSame('standard', $event->type);
        self::assertSame('standard', $event->data['type']);
    }

    public function test_hydrates_a_test_notification_with_previous_state(): void
    {
        $event = WebhookEvent::fromArray($this->fixture('webhook_event_transfer_test'));

        self::assertSame('transfers#state-change', $event->eventType);
        self::assertNotNull($event->previousState);
    }

    public function test_sent_at_timestamp(): void
    {
        $event = WebhookEvent::fromArray($this->fixture('webhook_event_transfer_state_change'));

        self::assertSame(strtotime('2026-12-23T06:57:48.766Z'), $event->sentAtTimestamp());
        self::assertNull((new WebhookEvent('x', null))->sentAtTimestamp());
        self::assertNull((new WebhookEvent('x', 'not a date'))->sentAtTimestamp());
    }

    public function test_keeps_working_with_the_older_payload_shape(): void
    {
        $event = WebhookEvent::fromArray(['type' => 'transfers#state-change', 'created_at' => '2026-01-01T00:00:00Z']);

        self::assertSame('transfers#state-change', $event->eventType);
        self::assertSame('2026-01-01T00:00:00Z', $event->sentAt);
        self::assertNull($event->resourceId);
        self::assertSame([], $event->data);
    }

    /**
     * @return array<string, mixed>
     */
    private function fixture(string $name): array
    {
        $json = file_get_contents(__DIR__.'/../../../Fixtures/wise/'.$name.'.json');
        self::assertIsString($json);
        $data = json_decode($json, true);
        self::assertIsArray($data);

        return $data;
    }
}
