<?php

namespace App\Octopus\GraphQL;

use Carbon\CarbonImmutable;

/**
 * The unit rates Octopus bills a meter point at over a range, each with the
 * times it applies. For a two-rate meter these show when the night rate
 * starts and ends, which the REST API does not publish.
 */
class RetrieveApplicableRates extends GraphQLRequest
{
    public function __construct(
        protected readonly string $accountNumber,
        protected readonly string $meterPointNumber,
        protected readonly CarbonImmutable $start,
        protected readonly CarbonImmutable $end,
        protected readonly int $first = 200,
    ) {}

    protected function document(): string
    {
        return <<<'GRAPHQL'
            query RetrieveApplicableRates($accountNumber: String!, $mpxn: String!, $startAt: DateTime!, $endAt: DateTime!, $first: Int) {
              applicableRates(accountNumber: $accountNumber, mpxn: $mpxn, startAt: $startAt, endAt: $endAt, first: $first) {
                edges { node { value validFrom validTo } }
              }
            }
            GRAPHQL;
    }

    protected function variables(): array
    {
        return [
            'accountNumber' => $this->accountNumber,
            'mpxn' => $this->meterPointNumber,
            'startAt' => $this->start->utc()->toIso8601ZuluString(),
            'endAt' => $this->end->utc()->toIso8601ZuluString(),
            'first' => $this->first,
        ];
    }
}
