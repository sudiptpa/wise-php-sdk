<?php

declare(strict_types=1);

use Sujip\Wise\Config\ClientConfig;
use Sujip\Wise\Resources\Webhook\Requests\CreateWebhookSubscriptionRequest;
use Sujip\Wise\Transport\Psr18Transport;
use Sujip\Wise\Wise;

require __DIR__.'/../vendor/autoload.php';

$config = ClientConfig::apiToken('your-token');
$transport = new Psr18Transport($yourPsr18Client);
$wise = Wise::client($config, $transport, $yourRequestFactory, $yourStreamFactory);

// Wise calls this URL during creation and expects a 2xx reply.
$subscription = $wise->webhook()->createProfileSubscription(
    123,
    CreateWebhookSubscriptionRequest::for('Transfers hook', 'transfers#state-change', 'https://example.com/webhook')
);

echo $subscription->id.PHP_EOL;
