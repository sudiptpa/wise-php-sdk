<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Webhook\Requests;

use Sujip\Wise\Exceptions\ValidationException;

final readonly class CreateWebhookSubscriptionRequest
{
    /**
     * @param  list<string>  $triggers  Used by the legacy body only. Prefer {@see self::for()}.
     */
    public function __construct(
        public string $url,
        public string $name,
        public array $triggers = [],
        public ?string $triggerOn = null,
        public ?string $deliveryVersion = null,
    ) {
        if (filter_var($this->url, FILTER_VALIDATE_URL) === false) {
            throw new ValidationException('url must be a valid absolute URL.');
        }

        if (trim($this->name) === '') {
            throw new ValidationException('name is required.');
        }

        if ($this->triggerOn !== null && trim($this->triggerOn) === '') {
            throw new ValidationException('triggerOn cannot be empty when provided.');
        }

        if ($this->deliveryVersion !== null && trim($this->deliveryVersion) === '') {
            throw new ValidationException('deliveryVersion cannot be empty when provided.');
        }

        foreach ($this->triggers as $trigger) {
            if (trim($trigger) === '') {
                throw new ValidationException('triggers cannot contain empty values.');
            }
        }
    }

    /**
     * Builds the body Wise documents: name, trigger_on and a delivery object.
     */
    public static function for(string $name, string $triggerOn, string $url, string $version = '4.0.0'): self
    {
        if (trim($triggerOn) === '') {
            throw new ValidationException('triggerOn is required.');
        }

        return new self(url: $url, name: $name, triggerOn: $triggerOn, deliveryVersion: $version);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->triggerOn !== null) {
            return [
                'name' => $this->name,
                'trigger_on' => $this->triggerOn,
                'delivery' => [
                    'version' => $this->deliveryVersion ?? '4.0.0',
                    'url' => $this->url,
                ],
            ];
        }

        $payload = [
            'url' => $this->url,
            'name' => $this->name,
        ];

        if ($this->triggers !== []) {
            $payload['triggers'] = $this->triggers;
        }

        return $payload;
    }
}
