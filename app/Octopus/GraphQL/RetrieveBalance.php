<?php

namespace App\Octopus\GraphQL;

/**
 * The account's balance, what Octopus expects it to be in a year, the
 * active payment schedule (usually a direct debit) and the billing cycle.
 */
class RetrieveBalance extends GraphQLRequest
{
    public function __construct(protected readonly string $accountNumber) {}

    protected function document(): string
    {
        return <<<'GRAPHQL'
            query RetrieveBalance($accountNumber: String!) {
              account(accountNumber: $accountNumber) {
                balance
                overdueBalance
                projectedBalance
                recommendedBalanceAdjustment
                billingOptions {
                  currentBillingPeriodStartDate
                  currentBillingPeriodEndDate
                  nextBillingDate
                }
                paymentSchedules(active: true, first: 5) {
                  edges {
                    node {
                      validFrom
                      validTo
                      paymentAmount
                      paymentDay
                      paymentFrequency
                      paymentFrequencyMultiplier
                      isVariablePaymentAmount
                      isPaymentHoliday
                      scheduleType
                    }
                  }
                }
              }
            }
            GRAPHQL;
    }

    protected function variables(): array
    {
        return ['accountNumber' => $this->accountNumber];
    }
}
