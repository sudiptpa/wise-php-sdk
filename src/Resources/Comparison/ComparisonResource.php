<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Comparison;

use Sujip\Wise\Resources\Comparison\Models\ProviderComparison;
use Sujip\Wise\Resources\Comparison\Requests\CompareProvidersRequest;
use Sujip\Wise\Resources\Resource;

final class ComparisonResource extends Resource
{
    /**
     * Compares price and speed for sending money on a route across providers.
     */
    public function get(CompareProvidersRequest $request): ProviderComparison
    {
        $payload = $this->client->request('GET', '/v4/comparisons', query: $request->toQuery());

        return ProviderComparison::fromArray($payload);
    }
}
