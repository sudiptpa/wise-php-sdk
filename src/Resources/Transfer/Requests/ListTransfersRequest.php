<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Transfer\Requests;

use Sujip\Wise\Exceptions\ValidationException;

final readonly class ListTransfersRequest
{
    /**
     * @param  string|null  $status  Comma separated status codes.
     */
    public function __construct(
        public ?int $profileId = null,
        public ?string $status = null,
        public ?string $sourceCurrency = null,
        public ?string $targetCurrency = null,
        public ?string $createdDateStart = null,
        public ?string $createdDateEnd = null,
        public ?int $limit = null,
        public ?int $offset = null,
    ) {
        if ($this->profileId !== null && $this->profileId <= 0) {
            throw new ValidationException('profileId must be greater than zero.');
        }

        foreach (['sourceCurrency' => $this->sourceCurrency, 'targetCurrency' => $this->targetCurrency] as $name => $currency) {
            if ($currency !== null && preg_match('/^[A-Z]{3}$/i', $currency) !== 1) {
                throw new ValidationException("{$name} must be a valid 3-letter currency code.");
            }
        }

        if ($this->limit !== null && $this->limit < 1) {
            throw new ValidationException('limit must be at least 1.');
        }

        if ($this->offset !== null && $this->offset < 0) {
            throw new ValidationException('offset cannot be negative.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        return array_filter([
            'profile' => $this->profileId,
            'status' => $this->status,
            'sourceCurrency' => $this->sourceCurrency === null ? null : strtoupper($this->sourceCurrency),
            'targetCurrency' => $this->targetCurrency === null ? null : strtoupper($this->targetCurrency),
            'createdDateStart' => $this->createdDateStart,
            'createdDateEnd' => $this->createdDateEnd,
            'limit' => $this->limit,
            'offset' => $this->offset,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
