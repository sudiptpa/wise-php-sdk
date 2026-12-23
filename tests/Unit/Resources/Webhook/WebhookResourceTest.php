<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\Webhook;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Resources\Webhook\Requests\CreateWebhookSubscriptionRequest;
use Sujip\Wise\Resources\Webhook\WebhookVerifier;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class WebhookResourceTest extends TestCase
{
    public function test_creates_application_subscription(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/webhook_subscription.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $subscription = $client->webhook()->createApplicationSubscription('client-key', new CreateWebhookSubscriptionRequest(
            url: 'https://example.com/hook',
            name: 'Transfers Hook',
            triggers: ['transfers#state-change'],
        ));

        self::assertSame('4001', $subscription->id);
        self::assertSame('/v3/applications/client-key/subscriptions', $transport->lastRequest()->getUri()->getPath());
    }

    public function test_lists_and_gets_profile_subscriptions(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/webhook_subscription.json');
        $transport = new FakeTransport([
            Psr7Factory::response(200, '['.(string) $fixture.']'),
            Psr7Factory::response(200, (string) $fixture),
        ]);
        $client = TestClientFactory::make($transport);

        $list = $client->webhook()->listProfileSubscriptions(123);
        self::assertCount(1, $list->all());
        self::assertSame('/v3/profiles/123/subscriptions', $transport->requests()[0]->getUri()->getPath());

        $single = $client->webhook()->getProfileSubscription(123, 4001);
        self::assertSame('4001', $single->id);
        self::assertSame('/v3/profiles/123/subscriptions/4001', $transport->requests()[1]->getUri()->getPath());
    }

    public function test_sends_application_test_notification(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(204, '')]);
        $client = TestClientFactory::make($transport);

        $client->webhook()->sendApplicationTestNotification('client-key', 4001);

        self::assertSame(
            '/v3/applications/client-key/subscriptions/4001/test-notifications',
            $transport->lastRequest()->getUri()->getPath(),
        );
        self::assertSame('POST', $transport->lastRequest()->getMethod());
    }

    public function test_verifier(): void
    {
        $verifier = new WebhookVerifier;
        $payload = '{"hello":"world"}';
        $secret = 'secret';
        $signature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        self::assertTrue($verifier->verify($payload, $signature, $secret));
    }

    public function test_verifier_accepts_algorithm_prefixed_signature_header_value(): void
    {
        $verifier = new WebhookVerifier;
        $payload = '{"hello":"world"}';
        $secret = 'secret';
        $signature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        self::assertTrue($verifier->verify($payload, 'sha256='.$signature, $secret));
    }

    public function test_legacy_constructor_keeps_its_original_body(): void
    {
        $request = new CreateWebhookSubscriptionRequest(
            url: 'https://example.com/hook',
            name: 'Transfers Hook',
            triggers: ['transfers#state-change'],
        );

        self::assertSame([
            'url' => 'https://example.com/hook',
            'name' => 'Transfers Hook',
            'triggers' => ['transfers#state-change'],
        ], $request->toArray());
    }

    public function test_for_builds_the_documented_body(): void
    {
        $request = CreateWebhookSubscriptionRequest::for('Transfers Hook', 'transfers#state-change', 'https://example.com/hook');

        self::assertSame([
            'name' => 'Transfers Hook',
            'trigger_on' => 'transfers#state-change',
            'delivery' => [
                'version' => '4.0.0',
                'url' => 'https://example.com/hook',
            ],
        ], $request->toArray());

        $custom = CreateWebhookSubscriptionRequest::for('Hook', 'profiles#state-change', 'https://example.com/hook', '4.1.0');
        self::assertSame('4.1.0', $custom->toArray()['delivery']['version']);
    }

    public function test_for_validates_input(): void
    {
        $this->expectException(\Sujip\Wise\Exceptions\ValidationException::class);
        CreateWebhookSubscriptionRequest::for('Hook', ' ', 'https://example.com/hook');
    }

    public function test_creates_and_reads_profile_subscription_with_uuid_id(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/webhook_subscription_full.json');
        $transport = new FakeTransport([
            Psr7Factory::response(201, (string) $fixture),
            Psr7Factory::response(200, (string) $fixture),
            Psr7Factory::response(204, ''),
        ]);
        $client = TestClientFactory::make($transport);
        $uuid = '3072d9f9-5f4e-4985-a8c8-da0ede681f3b';

        $created = $client->webhook()->createProfileSubscription(
            123,
            CreateWebhookSubscriptionRequest::for('Transfers Hook', 'transfers#state-change', 'https://example.com/hook'),
        );
        self::assertSame($uuid, $created->id);
        self::assertSame('https://example.com/hook', $created->url);
        self::assertSame('transfers#state-change', $created->triggerOn);
        self::assertSame('4.0.0', $created->deliveryVersion);
        self::assertTrue($created->enabled);
        self::assertSame('2026-12-23', $created->createdAt?->format('Y-m-d'));
        self::assertStringContainsString('"trigger_on":"transfers#state-change"', (string) $transport->requests()[0]->getBody());

        $client->webhook()->getProfileSubscription(123, $uuid);
        self::assertSame("/v3/profiles/123/subscriptions/{$uuid}", $transport->requests()[1]->getUri()->getPath());

        $client->webhook()->deleteProfileSubscription(123, $uuid);
        self::assertSame('DELETE', $transport->requests()[2]->getMethod());
        self::assertSame("/v3/profiles/123/subscriptions/{$uuid}", $transport->requests()[2]->getUri()->getPath());
    }
}
