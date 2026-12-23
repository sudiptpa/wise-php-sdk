<?php

declare(strict_types=1);

use Sujip\Wise\Resources\Webhook\Models\WebhookEvent;
use Sujip\Wise\Resources\Webhook\WebhookReplayProtector;
use Sujip\Wise\Resources\Webhook\WebhookSignatureVerifier;
use Sujip\Wise\Support\InMemoryWebhookReplayStore;

// Read the raw body. Do not decode it before checking the signature.
$payload = file_get_contents('php://input') ?: '';
$signature = $_SERVER['HTTP_X_SIGNATURE_SHA256'] ?? '';

// Use WebhookSignatureVerifier::production() for live traffic.
$verifier = WebhookSignatureVerifier::sandbox();

if (! $verifier->verify($payload, $signature)) {
    http_response_code(401);
    exit('Invalid signature');
}

$event = WebhookEvent::fromArray(json_decode($payload, true) ?: []);

$deliveryId = $_SERVER['HTTP_X_DELIVERY_ID'] ?? '';
$sentAt = $event->sentAtTimestamp();

if ($deliveryId !== '' && $sentAt !== null) {
    // Use a shared store such as Redis in production, so every server sees the same deliveries.
    $replayProtector = new WebhookReplayProtector(new InMemoryWebhookReplayStore, 300);
    $replayProtector->validate($deliveryId, $sentAt);
}

// Wise marks test notifications with X-Test-Notification: true.
if (($_SERVER['HTTP_X_TEST_NOTIFICATION'] ?? '') !== 'true') {
    // Handle $event->eventType, $event->resourceId, $event->currentState here.
}

http_response_code(200);
echo 'ok';
