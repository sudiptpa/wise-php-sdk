<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Comparison\Requests;

use Sujip\Wise\Exceptions\ValidationException;

final readonly class CompareProvidersRequest
{
    public const PROVIDER_TYPES = ['bank', 'moneyTransferProvider', 'travelMoney'];

    public string $sourceCurrency;

    public string $targetCurrency;

    /**
     * @param  list<string>|null  $providerTypes  any of `bank`, `moneyTransferProvider`, `travelMoney`
     * @param  list<string>|null  $providers  provider aliases
     * @param  string|null  $filter  `POPULAR` limits the result to the most popular providers
     */
    private function __construct(
        string $sourceCurrency,
        string $targetCurrency,
        public ?float $sendAmount,
        public ?float $recipientGetsAmount,
        public ?string $sourceCountry = null,
        public ?string $targetCountry = null,
        public ?string $providerCountry = null,
        public ?string $filter = null,
        public ?int $numberOfProviders = null,
        public ?array $providerTypes = null,
        public ?array $providers = null,
        public ?bool $excludePartners = null,
        public ?bool $includeWise = null,
        public ?string $payInMethod = null,
        public ?float $midMarketRate = null,
        public ?float $wiseFee = null,
        public ?string $wiseEstimatedDelivery = null,
        public ?string $wiseQuoteCreatedTime = null,
    ) {
        $this->sourceCurrency = self::code($sourceCurrency, 'sourceCurrency', 3);
        $this->targetCurrency = self::code($targetCurrency, 'targetCurrency', 3);

        $amount = $sendAmount ?? $recipientGetsAmount;
        if ($amount === null || $amount <= 0) {
            throw new ValidationException('The amount must be greater than 0.');
        }

        foreach (['sourceCountry' => $sourceCountry, 'targetCountry' => $targetCountry, 'providerCountry' => $providerCountry] as $name => $country) {
            if ($country !== null) {
                self::code($country, $name, 2);
            }
        }

        if ($filter !== null && $filter !== 'POPULAR') {
            throw new ValidationException('filter must be POPULAR.');
        }

        if ($numberOfProviders !== null && $numberOfProviders < 1) {
            throw new ValidationException('numberOfProviders must be at least 1.');
        }

        foreach ($providerTypes ?? [] as $type) {
            if (! in_array($type, self::PROVIDER_TYPES, true)) {
                throw new ValidationException('providerTypes must only contain: '.implode(', ', self::PROVIDER_TYPES).'.');
            }
        }

        if (($providerTypes === []) || ($providers === [])) {
            throw new ValidationException('providerTypes and providers must not be empty when given.');
        }
    }

    /**
     * Compares what providers charge to send a fixed amount in the source currency.
     *
     * @param  array<string, mixed>  $options  any filter named like a constructor argument, for example `providerTypes`
     */
    public static function forSendAmount(string $sourceCurrency, string $targetCurrency, float $amount, array $options = []): self
    {
        return self::make($sourceCurrency, $targetCurrency, $amount, null, $options);
    }

    /**
     * Compares what providers charge for the recipient to get a fixed amount in the target currency.
     *
     * @param  array<string, mixed>  $options  any filter named like a constructor argument, for example `providerTypes`
     */
    public static function forRecipientGetsAmount(string $sourceCurrency, string $targetCurrency, float $amount, array $options = []): self
    {
        return self::make($sourceCurrency, $targetCurrency, null, $amount, $options);
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toQuery(): array
    {
        return [
            'sourceCurrency' => $this->sourceCurrency,
            'targetCurrency' => $this->targetCurrency,
            'sendAmount' => $this->sendAmount,
            'recipientGetsAmount' => $this->recipientGetsAmount,
            'sourceCountry' => $this->sourceCountry,
            'targetCountry' => $this->targetCountry,
            'providerCountry' => $this->providerCountry,
            'filter' => $this->filter,
            'numberOfProviders' => $this->numberOfProviders,
            'providerTypes' => $this->providerTypes === null ? null : implode(',', $this->providerTypes),
            'providers' => $this->providers === null ? null : implode(',', $this->providers),
            'excludePartners' => $this->excludePartners === null ? null : ($this->excludePartners ? 'true' : 'false'),
            'includeWise' => $this->includeWise === null ? null : ($this->includeWise ? 'true' : 'false'),
            'payInMethod' => $this->payInMethod,
            'midMarketRate' => $this->midMarketRate,
            'wiseFee' => $this->wiseFee,
            'wiseEstimatedDelivery' => $this->wiseEstimatedDelivery,
            'wiseQuoteCreatedTime' => $this->wiseQuoteCreatedTime,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private static function make(string $sourceCurrency, string $targetCurrency, ?float $send, ?float $get, array $options): self
    {
        $allowed = ['sourceCountry', 'targetCountry', 'providerCountry', 'filter', 'numberOfProviders', 'providerTypes', 'providers', 'excludePartners', 'includeWise', 'payInMethod', 'midMarketRate', 'wiseFee', 'wiseEstimatedDelivery', 'wiseQuoteCreatedTime'];
        $unknown = array_diff(array_keys($options), $allowed);
        if ($unknown !== []) {
            throw new ValidationException('Unknown option: '.implode(', ', $unknown).'.');
        }

        foreach (['sourceCountry', 'targetCountry', 'providerCountry'] as $key) {
            if (isset($options[$key]) && is_string($options[$key])) {
                $options[$key] = strtoupper(trim($options[$key]));
            }
        }

        return new self($sourceCurrency, $targetCurrency, $send, $get, ...$options);
    }

    private static function code(string $value, string $name, int $length): string
    {
        $code = strtoupper(trim($value));
        if (preg_match('/^[A-Z]{'.$length.'}$/', $code) !== 1) {
            throw new ValidationException("{$name} must be a {$length} letter code.");
        }

        return $code;
    }
}
