<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\RecipientAccount;

use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\RecipientAccount\Collections\AccountRequirementCollection;
use Sujip\Wise\Resources\RecipientAccount\Collections\RecipientAccountCollection;
use Sujip\Wise\Resources\RecipientAccount\Models\AccountRequirement;
use Sujip\Wise\Resources\RecipientAccount\Models\RecipientAccount;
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

    public function list(?int $profileId = null): RecipientAccountCollection
    {
        $payload = $this->client->request('GET', '/v1/accounts', query: ['profile' => $profileId]);
        $items = [];
        foreach ($payload as $item) {
            if (is_array($item)) {
                $items[] = RecipientAccount::fromArray($item);
            }
        }

        return new RecipientAccountCollection($items);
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
