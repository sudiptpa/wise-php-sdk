<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Transfer\Models;

use DateTimeImmutable;
use Sujip\Wise\Contracts\Hydratable;
use Sujip\Wise\Hydration\Cast;
use Sujip\Wise\Resources\Transfer\Enums\TransferStatus;
use Sujip\Wise\Resources\Transfer\Enums\TransferType;

final readonly class Transfer implements Hydratable
{
    public function __construct(
        public int $id,
        public int $targetAccount,
        public ?string $quoteUuid,
        public string $status,
        public ?string $type = null,
        public ?string $reference = null,
        public ?string $sourceCurrency = null,
        public ?float $sourceValue = null,
        public ?string $targetCurrency = null,
        public ?float $targetValue = null,
        public ?float $rate = null,
        public ?DateTimeImmutable $created = null,
        public ?string $customerTransactionId = null,
        public ?bool $hasActiveIssues = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: Cast::int($data, 'id', 0) ?? 0,
            targetAccount: Cast::int($data, 'targetAccount', 0) ?? 0,
            quoteUuid: Cast::string($data, 'quoteUuid'),
            status: strtolower(Cast::string($data, 'status', '') ?? ''),
            type: Cast::string($data, 'type'),
            reference: Cast::string($data, 'reference'),
            sourceCurrency: Cast::string($data, 'sourceCurrency'),
            sourceValue: Cast::float($data, 'sourceValue'),
            targetCurrency: Cast::string($data, 'targetCurrency'),
            targetValue: Cast::float($data, 'targetValue'),
            rate: Cast::float($data, 'rate'),
            created: Cast::dateTime($data, 'created'),
            customerTransactionId: Cast::string($data, 'customerTransactionId'),
            hasActiveIssues: Cast::bool($data, 'hasActiveIssues'),
        );
    }

    public function typeEnum(): ?TransferType
    {
        return $this->type === null ? null : TransferType::tryFrom($this->type);
    }

    public function statusEnum(): ?TransferStatus
    {
        return TransferStatus::tryFrom($this->status);
    }

    public function isCompleted(): bool
    {
        $status = $this->statusEnum();

        return $status === TransferStatus::OutgoingPaymentSent;
    }

    public function isPending(): bool
    {
        $status = $this->statusEnum();

        return $status === TransferStatus::IncomingPaymentWaiting
            || $status === TransferStatus::IncomingPaymentInitiated
            || $status === TransferStatus::Processing
            || $status === TransferStatus::FundsConverted;
    }

    public function isCancelled(): bool
    {
        $status = $this->statusEnum();

        return $status === TransferStatus::Cancelled
            || $status === TransferStatus::FundsRefunded
            || $status === TransferStatus::BouncedBack
            || $status === TransferStatus::ChargedBack;
    }
}
