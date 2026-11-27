<?php

namespace App\Octopus\GraphQL;

use Carbon\CarbonImmutable;

/**
 * One page of the charges, payments, credits and refunds posted to the
 * account in a date range, newest first.
 */
class RetrieveTransactions extends GraphQLRequest
{
    /**
     * @param  CarbonImmutable  $postedTo  exclusive
     */
    public function __construct(
        protected readonly string $accountNumber,
        protected readonly CarbonImmutable $postedFrom,
        protected readonly CarbonImmutable $postedTo,
        protected readonly int $first,
        protected readonly ?string $after = null,
    ) {}

    protected function document(): string
    {
        return <<<'GRAPHQL'
            query RetrieveTransactions($accountNumber: String!, $postedFrom: Date, $postedTo: Date, $first: Int, $after: String) {
              account(accountNumber: $accountNumber) {
                transactions(fromDate: $postedFrom, toDate: $postedTo, first: $first, after: $after, orderBy: POSTED_DATE_DESC) {
                  pageInfo { hasNextPage endCursor }
                  edges {
                    node {
                      __typename
                      postedDate
                      title
                      amounts { net tax gross }
                      balanceCarriedForward
                      isReversed
                      ... on Charge {
                        isExport
                        consumption { startDate endDate quantity unit usageCost supplyCharge }
                      }
                    }
                  }
                }
              }
            }
            GRAPHQL;
    }

    protected function variables(): array
    {
        return array_filter([
            'accountNumber' => $this->accountNumber,
            'postedFrom' => $this->postedFrom->toDateString(),
            'postedTo' => $this->postedTo->toDateString(),
            'first' => $this->first,
            'after' => $this->after,
        ], fn ($value) => $value !== null);
    }
}
