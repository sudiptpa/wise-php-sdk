<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Requests;

use stdClass;
use Sujip\Wise\Exceptions\ValidationException;

/**
 * Body for `POST /quotes/{quoteId}/account-requirements`. Send the values collected so far and Wise
 * returns the fields that apply to them, for example `address.state` once `address.country` is US.
 */
final readonly class RefreshAccountRequirementsRequest
{
    /** @param  array<string, mixed>  $details  Values entered so far, keyed like the create recipient `details`. */
    public function __construct(
        public string $currency,
        public string $type,
        public array $details = [],
    ) {
        if (preg_match('/^[A-Za-z]{3}$/', $this->currency) !== 1) {
            throw new ValidationException('currency must be a valid 3-letter currency code.');
        }

        if (trim($this->type) === '') {
            throw new ValidationException('type is required.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'currency' => strtoupper($this->currency),
            'type' => $this->type,
            'details' => $this->details === [] ? new stdClass : $this->details,
        ];
    }
}
