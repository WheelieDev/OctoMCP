<?php

namespace App\Energy;

use App\Octopus\GraphQL\RetrieveBalance;
use App\Octopus\GraphQL\RetrieveBills;
use App\Octopus\GraphQL\RetrieveTransactions;

/**
 * The account's money from Octopus's GraphQL API: its balance, bills and
 * transactions. Octopus gives amounts in pence, with a positive balance
 * meaning the account is in credit; these come back in pounds.
 */
class Billing
{
    private const TRANSACTIONS_PAGE_SIZE = 100;

    /**
     * @return array<string, mixed>
     */
    public function balance(EnergyAccount $account): array
    {
        $data = $account->octopusGraphQL()->fetch(new RetrieveBalance($account->accountNumber()))['account'] ?? [];
        $balance = (int) ($data['balance'] ?? 0);
        $billing = $data['billingOptions'] ?? [];

        return [
            'balance_pounds' => CostCalculator::pounds($balance),
            'in_credit' => $balance >= 0,
            'overdue_pounds' => CostCalculator::pounds((int) ($data['overdueBalance'] ?? 0)),
            'projected_balance_in_a_year_pounds' => self::poundsOrNull($data['projectedBalance'] ?? null),
            'recommended_top_up_pounds' => self::poundsOrNull($data['recommendedBalanceAdjustment'] ?? null),
            'current_billing_period' => [
                'from' => $billing['currentBillingPeriodStartDate'] ?? null,
                'to' => $billing['currentBillingPeriodEndDate'] ?? null,
                'next_bill_date' => $billing['nextBillingDate'] ?? null,
            ],
            'payment_schedules' => collect($data['paymentSchedules']['edges'] ?? [])
                ->pluck('node')
                ->filter()
                ->map(fn (array $schedule) => [
                    'method' => $schedule['scheduleType'] ?? null,
                    'amount_pounds' => CostCalculator::pounds((int) ($schedule['paymentAmount'] ?? 0)),
                    'frequency' => self::frequency($schedule),
                    'payment_day_of_month' => $schedule['paymentDay'] ?? null,
                    'varies_with_usage' => (bool) ($schedule['isVariablePaymentAmount'] ?? false),
                    'is_payment_holiday' => (bool) ($schedule['isPaymentHoliday'] ?? false),
                    'since' => $schedule['validFrom'] ?? null,
                    'until' => $schedule['validTo'] ?? null,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Bills issued in the period, newest first.
     *
     * @return array<string, mixed>
     */
    public function bills(EnergyAccount $account, Period $period, int $limit): array
    {
        $data = $account->octopusGraphQL()->fetch(new RetrieveBills($account->accountNumber(), $period->from, $period->to, $limit))['account']['bills'] ?? [];

        return [
            'total_bills_in_period' => (int) ($data['totalCount'] ?? 0),
            'bills' => collect($data['edges'] ?? [])
                ->pluck('node')
                ->filter()
                ->map(fn (array $bill) => [
                    'bill_id' => $bill['id'] ?? null,
                    'type' => strtolower((string) ($bill['billType'] ?? '')),
                    'issued_on' => $bill['issuedDate'] ?? null,
                    'covers_from' => $bill['fromDate'] ?? null,
                    'covers_to' => $bill['toDate'] ?? null,
                    'opening_balance_pounds' => self::poundsOrNull($bill['openingBalance'] ?? null),
                    'closing_balance_pounds' => self::poundsOrNull($bill['closingBalance'] ?? null),
                    'charges_pounds' => self::poundsOrNull($bill['totalCharges']['grossTotal'] ?? null),
                    'charges_vat_pounds' => self::poundsOrNull($bill['totalCharges']['taxTotal'] ?? null),
                    'credits_pounds' => self::poundsOrNull($bill['totalCredits']['grossTotal'] ?? null),
                    'payment_due_on' => $bill['paymentDueDate'] ?? null,
                    'is_final' => $bill['isFinal'] ?? null,
                    'pdf_url' => $bill['attachments']['edges'][0]['node']['temporaryUrl'] ?? null,
                    'pdf_url_expires_at' => $bill['attachments']['edges'][0]['node']['temporaryUrlExpiresAt'] ?? null,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Transactions posted in the period, newest first, up to the limit.
     *
     * @return array<string, mixed>
     */
    public function transactions(EnergyAccount $account, Period $period, int $limit): array
    {
        $transactions = [];
        $after = null;

        do {
            $page = $account->octopusGraphQL()->fetch(new RetrieveTransactions(
                $account->accountNumber(),
                $period->from,
                $period->to,
                min(self::TRANSACTIONS_PAGE_SIZE, $limit - count($transactions)),
                $after,
            ))['account']['transactions'] ?? [];

            foreach ($page['edges'] ?? [] as $edge) {
                if (is_array($edge['node'] ?? null)) {
                    $transactions[] = $this->transaction($edge['node']);
                }
            }

            $after = ($page['pageInfo']['hasNextPage'] ?? false) ? ($page['pageInfo']['endCursor'] ?? null) : null;
        } while ($after !== null && count($transactions) < $limit);

        $counted = collect($transactions)->reject(fn (array $transaction) => $transaction['is_reversed']);

        return [
            'more_not_shown' => $after !== null,
            'total_charges_pounds' => round($counted->whereIn('type', ['charge', 'refund'])->sum('amount_pounds'), 2),
            'total_paid_or_credited_pounds' => round($counted->whereIn('type', ['payment', 'credit'])->sum('amount_pounds'), 2),
            'transactions' => $transactions,
        ];
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function transaction(array $node): array
    {
        $type = strtolower((string) ($node['__typename'] ?? 'transaction'));
        $consumption = $node['consumption'] ?? null;

        return [
            'posted_on' => $node['postedDate'] ?? null,
            'type' => $type,
            'title' => $node['title'] ?? null,
            'amount_pounds' => CostCalculator::pounds((int) ($node['amounts']['gross'] ?? 0)),
            'balance_after_pounds' => self::poundsOrNull($node['balanceCarriedForward'] ?? null),
            'is_reversed' => (bool) ($node['isReversed'] ?? false),
            ...($type === 'charge' ? ['is_export' => (bool) ($node['isExport'] ?? false)] : []),
            ...(is_array($consumption) ? ['usage' => [
                'from' => $consumption['startDate'] ?? null,
                'to' => $consumption['endDate'] ?? null,
                'quantity' => is_numeric($consumption['quantity'] ?? null) ? round((float) $consumption['quantity'], 3) : null,
                'unit' => $consumption['unit'] ?? null,
                'energy_pounds' => self::poundsOrNull($consumption['usageCost'] ?? null),
                'standing_charges_pounds' => self::poundsOrNull($consumption['supplyCharge'] ?? null),
            ]] : []),
        ];
    }

    /**
     * "monthly", "weekly" or "planned", with how many of each for longer cycles.
     *
     * @param  array<string, mixed>  $schedule
     */
    private static function frequency(array $schedule): ?string
    {
        if (blank($schedule['paymentFrequency'] ?? null)) {
            return null;
        }

        $frequency = strtolower($schedule['paymentFrequency']);
        $multiplier = (int) ($schedule['paymentFrequencyMultiplier'] ?? 1);

        return $multiplier > 1 ? "{$frequency}, every {$multiplier}" : $frequency;
    }

    private static function poundsOrNull(mixed $pence): ?float
    {
        return is_numeric($pence) ? CostCalculator::pounds((float) $pence) : null;
    }
}
