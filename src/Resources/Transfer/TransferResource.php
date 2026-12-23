<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Transfer;

use Sujip\Wise\Resources\Resource;
use Sujip\Wise\Resources\Transfer\Collections\TransferCollection;
use Sujip\Wise\Resources\Transfer\Collections\TransferPaymentCollection;
use Sujip\Wise\Resources\Transfer\Models\Transfer;
use Sujip\Wise\Resources\Transfer\Models\TransferDeliveryEstimate;
use Sujip\Wise\Resources\Transfer\Models\TransferPayment;
use Sujip\Wise\Resources\Transfer\Models\TransferRequirements;
use Sujip\Wise\Resources\Transfer\Requests\CreateTransferRequest;
use Sujip\Wise\Resources\Transfer\Requests\ListTransfersRequest;
use Sujip\Wise\Resources\Transfer\Requests\TransferRequirementsRequest;

final class TransferResource extends Resource
{
    public function create(CreateTransferRequest $request): Transfer
    {
        $payload = $this->client->request('POST', '/v1/transfers', body: $request->toArray());

        return Transfer::fromArray($payload);
    }

    public function get(int $transferId): Transfer
    {
        $payload = $this->client->request('GET', "/v1/transfers/{$transferId}");

        return Transfer::fromArray($payload);
    }

    /**
     * Returns when Wise currently expects the money to reach the recipient. This is not a guarantee.
     *
     * @param  string|null  $timezone  timezone id for the formatted text, for example `Australia/Sydney`. Wise uses UTC when it is left out.
     */
    public function deliveryEstimate(int $transferId, ?string $timezone = null): TransferDeliveryEstimate
    {
        $payload = $this->client->request('GET', "/v1/delivery-estimates/{$transferId}", query: [
            'timezone' => $timezone === null || trim($timezone) === '' ? null : trim($timezone),
        ]);

        return TransferDeliveryEstimate::fromArray($payload);
    }

    /**
     * Lists the completed payments that funded a transfer. The list is empty until the transfer is funded.
     */
    public function payments(int $transferId): TransferPaymentCollection
    {
        $payload = $this->client->request('GET', "/v1/transfers/{$transferId}/payments");
        $items = [];
        foreach ($payload as $item) {
            if (is_array($item)) {
                $items[] = TransferPayment::fromArray($item);
            }
        }

        return new TransferPaymentCollection($items);
    }

    public function list(?ListTransfersRequest $request = null): TransferCollection
    {
        $payload = $this->client->request('GET', '/v1/transfers', query: $request?->toQuery() ?? []);
        $items = [];
        foreach ($payload as $item) {
            if (is_array($item)) {
                $items[] = Transfer::fromArray($item);
            }
        }

        return new TransferCollection($items);
    }

    public function cancel(int $transferId): Transfer
    {
        $payload = $this->client->request('PUT', "/v1/transfers/{$transferId}/cancel");

        return Transfer::fromArray($payload);
    }

    public function requirements(TransferRequirementsRequest $request): TransferRequirements
    {
        $payload = $this->client->request('POST', '/v1/transfer-requirements', body: $request->toArray());

        return TransferRequirements::fromArray($payload);
    }
}
