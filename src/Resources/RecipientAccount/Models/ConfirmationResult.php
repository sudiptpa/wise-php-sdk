<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Models;

use DateTimeImmutable;
use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

/**
 * The result of Wise checking a recipient's details with the receiving bank (confirmation of payee).
 * Wise only fills this in for currencies that support recipient verification.
 *
 * Built from the OpenAPI spec and the verification guide. Not yet checked against a live response, because
 * the sandbox does not return confirmations.
 */
final readonly class ConfirmationResult implements Hydratable
{
    /**
     * @param  list<ConfirmationCheck>  $outcomes
     */
    public function __construct(
        public bool $acceptedOutcomes,
        public ?DateTimeImmutable $acceptedAt,
        public ?string $quoteId,
        public array $outcomes,
    ) {}

    public static function fromArray(array $data): static
    {
        $outcomes = [];
        foreach (Cast::list($data, 'outcomes') as $outcome) {
            $outcomes[] = ConfirmationCheck::fromArray($outcome);
        }

        return new self(
            acceptedOutcomes: Cast::bool($data, 'acceptedOutcomes', false) ?? false,
            acceptedAt: Cast::dateTime($data, 'acceptedAt'),
            quoteId: Cast::string($data, 'quoteId'),
            outcomes: $outcomes,
        );
    }

    /**
     * True when any check needs the customer to accept it before the recipient can be used.
     */
    public function requiresCustomerAcceptance(): bool
    {
        foreach ($this->outcomes as $outcome) {
            if ($outcome->requiresCustomerAcceptance) {
                return true;
            }
        }

        return false;
    }
}
