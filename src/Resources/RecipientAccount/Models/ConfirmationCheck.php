<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount\Models;

use DateTimeImmutable;
use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;

/**
 * One verification check. Not yet checked against a live response, see {@see ConfirmationResult}.
 */
final readonly class ConfirmationCheck implements Hydratable
{
    /**
     * @param  string  $type  `ACCOUNT_EXISTENCE`, `NAME_MATCHING` or `NAME_RESOLUTION`
     * @param  string  $outcome  `SUCCESS`, `PARTIAL_FAILURE`, `FAILURE` or `COULD_NOT_CHECK`
     * @param  list<string>  $fieldsChecked
     * @param  list<string>  $recommendedUpdates
     */
    public function __construct(
        public string $type,
        public string $outcome,
        public ?DateTimeImmutable $timestamp,
        public bool $requiresCustomerAcceptance,
        public array $fieldsChecked,
        public ?string $providedName,
        public ?string $resolvedName,
        public ?string $message,
        public array $recommendedUpdates,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            type: Cast::string($data, 'type', '') ?? '',
            outcome: Cast::string($data, 'outcome', '') ?? '',
            timestamp: Cast::dateTime($data, 'timestamp'),
            requiresCustomerAcceptance: Cast::bool($data, 'requiresCustomerAcceptance', false) ?? false,
            fieldsChecked: self::strings($data['fieldsChecked'] ?? null),
            providedName: Cast::string($data, 'providedName'),
            resolvedName: Cast::string($data, 'resolvedName'),
            message: Cast::string($data, 'message'),
            recommendedUpdates: self::strings($data['recommendedUpdates'] ?? null),
        );
    }

    public function succeeded(): bool
    {
        return $this->outcome === 'SUCCESS';
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_string'));
    }
}
