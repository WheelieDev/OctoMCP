<?php

namespace App\Octopus\GraphQL;

use Carbon\CarbonImmutable;

/**
 * Bills (statements) issued in a date range, newest first, with their
 * totals and a short-lived link to each PDF.
 */
class RetrieveBills extends GraphQLRequest
{
    public function __construct(
        protected readonly string $accountNumber,
        protected readonly CarbonImmutable $issuedFrom,
        protected readonly CarbonImmutable $issuedTo,
        protected readonly int $first,
    ) {}

    protected function document(): string
    {
        return <<<'GRAPHQL'
            query RetrieveBills($accountNumber: String!, $issuedFrom: Date, $issuedTo: Date, $first: Int) {
              account(accountNumber: $accountNumber) {
                bills(issuedFromDate: $issuedFrom, issuedToDate: $issuedTo, first: $first, orderBy: ISSUED_DATE_DESC) {
                  totalCount
                  edges {
                    node {
                      id
                      billType
                      issuedDate
                      fromDate
                      toDate
                      attachments(first: 1) {
                        edges { node { temporaryUrl temporaryUrlExpiresAt } }
                      }
                      ... on StatementType {
                        openingBalance
                        closingBalance
                        paymentDueDate
                        consumptionStartDate
                        consumptionEndDate
                        isFinal
                        totalCharges { netTotal taxTotal grossTotal }
                        totalCredits { grossTotal }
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
        return [
            'accountNumber' => $this->accountNumber,
            'issuedFrom' => $this->issuedFrom->toDateString(),
            'issuedTo' => $this->issuedTo->toDateString(),
            'first' => $this->first,
        ];
    }
}
