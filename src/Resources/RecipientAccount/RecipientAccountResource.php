<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount;

use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\RecipientAccount\Collections\AccountRequirementCollection;
use Sujip\Wise\Resources\RecipientAccount\Collections\RecipientAccountCollection;
use Sujip\Wise\Resources\RecipientAccount\Models\AccountRequirement;
use Sujip\Wise\Resources\RecipientAccount\Models\RecipientAccount;
use Sujip\Wise\Resources\RecipientAccount\Models\RecipientCompatibility;
use Sujip\Wise\Resources\RecipientAccount\Models\RecipientListPage;
use Sujip\Wise\Resources\RecipientAccount\Requests\CreateRecipientAccountRequest;
use Sujip\Wise\Resources\RecipientAccount\Requests\RefreshAccountRequirementsRequest;
use Sujip\Wise\Resources\Resource;

final class RecipientAccountResource extends Resource
{
    public function create(CreateRecipientAccountRequest $request): RecipientAccount
    {
        $payload = $this->client->request('POST', '/v1/accounts', body: $request->toArray());

        return RecipientAccount::fromArray($payload);
    }

    public function list(?int $profileId = null, ?string $currency = null): RecipientAccountCollection
    {
        $payload = $this->client->request('GET', '/v1/accounts', query: [
            'profile' => $profileId,
            'currency' => $this->normalizeCurrency($currency),
        ]);
        $items = [];
        foreach ($payload as $item) {
            if (is_array($item)) {
                $items[] = RecipientAccount::fromArray($item);
            }
        }

        return new RecipientAccountCollection($items);
    }

    /**
     * Lists active recipients one page at a time. Pass `seekPositionForNext` from the previous page to
     * fetch the next one. Unlike `list()`, this leaves out the profile's own balance accounts.
     *
     * @param  list<string>|null  $types  recipient account types, for example `['iban', 'sort_code']`
     * @param  int|null  $size  page size, 1 to 20
     */
    public function search(
        ?int $profileId = null,
        ?string $currency = null,
        ?array $types = null,
        ?bool $ownedByCustomer = null,
        ?int $size = null,
        ?int $seekPosition = null,
    ): RecipientListPage {
        if ($size !== null && ($size < 1 || $size > 20)) {
            throw new ValidationException('size must be between 1 and 20.');
        }

        $payload = $this->client->request('GET', '/v2/accounts', query: [
            'profileId' => $profileId,
            'currency' => $this->normalizeCurrency($currency),
            'type' => $this->typeFilter($types),
            'ownedByCustomer' => $ownedByCustomer === null ? null : ($ownedByCustomer ? 'true' : 'false'),
            'size' => $size,
            'seekPosition' => $seekPosition,
        ]);

        return RecipientListPage::fromArray($payload);
    }

    /**
     * Deactivates a recipient. This cannot be undone, but a new recipient can be created with the same
     * details. Wise answers 403 when the recipient is already inactive.
     */
    public function deactivate(int $accountId): void
    {
        $this->client->request('DELETE', "/v1/accounts/{$accountId}");
    }

    /**
     * Checks a recipient against a quote before a transfer is created. Wise validates the recipient's details
     * again, checks the fields the quote's route needs (for example an address for USD) and, for supported
     * currencies, verifies the details with the recipient's bank. Wise answers 422 when something is missing.
     */
    public function checkCompatibility(int $accountId, string $quoteId): RecipientCompatibility
    {
        $quoteId = $this->encodedQuoteId($quoteId);
        $payload = $this->client->request('POST', "/v1/accounts/{$accountId}/quotes/{$quoteId}/compatibility");

        return RecipientCompatibility::fromArray($payload);
    }

    public function get(int $accountId): RecipientAccount
    {
        $payload = $this->client->request('GET', "/v1/accounts/{$accountId}");

        return RecipientAccount::fromArray($payload);
    }

    /**
     * Lists the recipient account types for the quote's route and the fields each one needs.
     *
     * @param  string|null  $originatorLegalEntityType  `BUSINESS` or `PRIVATE`
     */
    public function requirements(
        string $quoteId,
        ?string $originatorLegalEntityType = null,
        ?bool $addressRequired = null,
    ): AccountRequirementCollection {
        $quoteId = $this->encodedQuoteId($quoteId);
        $payload = $this->client->request(
            'GET',
            "/v1/quotes/{$quoteId}/account-requirements",
            query: [
                'originatorLegalEntityType' => $this->normalizeEntityType($originatorLegalEntityType),
                'addressRequired' => $addressRequired === null ? null : ($addressRequired ? 'true' : 'false'),
            ],
            headers: ['Accept-Minor-Version' => '1'],
        );

        return $this->requirementCollection($payload);
    }

    /**
     * Sends the values collected so far and returns the requirements that apply to them. Call this again
     * when a field with `refreshRequirementsOnChange` changes.
     */
    public function refreshRequirements(
        string $quoteId,
        RefreshAccountRequirementsRequest $request,
        ?string $originatorLegalEntityType = null,
    ): AccountRequirementCollection {
        $quoteId = $this->encodedQuoteId($quoteId);
        $payload = $this->client->request(
            'POST',
            "/v1/quotes/{$quoteId}/account-requirements",
            query: ['originatorLegalEntityType' => $this->normalizeEntityType($originatorLegalEntityType)],
            body: $request->toArray(),
            headers: ['Accept-Minor-Version' => '1'],
        );

        return $this->requirementCollection($payload);
    }

    /** @param  array<int|string, mixed>  $payload */
    private function requirementCollection(array $payload): AccountRequirementCollection
    {
        $items = [];
        foreach ($payload as $item) {
            if (is_array($item)) {
                $items[] = AccountRequirement::fromArray($item);
            }
        }

        return new AccountRequirementCollection($items);
    }

    private function normalizeCurrency(?string $currency): ?string
    {
        if ($currency === null) {
            return null;
        }

        $normalized = strtoupper(trim($currency));
        if (preg_match('/^[A-Z]{3}$/', $normalized) !== 1) {
            throw new ValidationException('currency must be a 3 letter code.');
        }

        return $normalized;
    }

    /** @param  list<string>|null  $types */
    private function typeFilter(?array $types): ?string
    {
        if ($types === null) {
            return null;
        }

        $clean = array_values(array_filter(array_map(static fn (string $type): string => trim($type), $types), static fn (string $type): bool => $type !== ''));
        if ($clean === []) {
            throw new ValidationException('types must contain at least one account type.');
        }

        return implode(',', $clean);
    }

    private function encodedQuoteId(string $quoteId): string
    {
        if (trim($quoteId) === '') {
            throw new ValidationException('quoteId is required.');
        }

        return rawurlencode($quoteId);
    }

    private function normalizeEntityType(?string $type): ?string
    {
        if ($type === null) {
            return null;
        }

        $normalized = strtoupper(trim($type));
        if (! in_array($normalized, ['BUSINESS', 'PRIVATE'], true)) {
            throw new ValidationException('originatorLegalEntityType must be BUSINESS or PRIVATE.');
        }

        return $normalized;
    }
}
