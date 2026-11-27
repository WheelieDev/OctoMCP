<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\OctoServer;
use App\Mcp\Tools\GetAccountBalance;
use App\Mcp\Tools\GetBills;
use App\Mcp\Tools\GetTransactions;
use App\Octopus\GraphQL\ObtainKrakenToken;
use App\Octopus\GraphQL\RetrieveBills;
use App\Octopus\GraphQL\RetrieveTransactions;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Laravel\Facades\Saloon;
use Tests\Concerns\FakesOctopus;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use FakesOctopus;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-27 15:10:00', 'Europe/London'));
    }

    private function directDebit(int $pence, string $since): array
    {
        return ['node' => [
            'validFrom' => $since,
            'validTo' => null,
            'paymentAmount' => $pence,
            'paymentDay' => 7,
            'paymentFrequency' => 'Monthly',
            'paymentFrequencyMultiplier' => 1,
            'isVariablePaymentAmount' => false,
            'isPaymentHoliday' => false,
            'scheduleType' => 'DIRECT_DEBIT',
        ]];
    }

    private function statement(string $id, string $issued, string $from, string $to, int $opening, int $closing): array
    {
        return [
            'id' => $id,
            'billType' => 'STATEMENT',
            'issuedDate' => $issued,
            'fromDate' => $from,
            'toDate' => $to,
            'attachments' => ['edges' => [['node' => ['temporaryUrl' => "https://example.test/{$id}.pdf", 'temporaryUrlExpiresAt' => '2026-11-27T16:10:00+00:00']]]],
            'openingBalance' => $opening,
            'closingBalance' => $closing,
            'paymentDueDate' => '2026-11-16',
            'consumptionStartDate' => null,
            'consumptionEndDate' => null,
            'isFinal' => false,
            'totalCharges' => ['netTotal' => 7650, 'taxTotal' => 383, 'grossTotal' => 8033],
            'totalCredits' => ['grossTotal' => 0],
        ];
    }

    private function transaction(string $type, string $posted, int $pence, int $balanceAfter, array $extra = []): array
    {
        return [
            '__typename' => $type,
            'postedDate' => $posted,
            'title' => $type === 'Payment' ? 'Direct debit' : 'Electricity',
            'amounts' => ['net' => $pence, 'tax' => 0, 'gross' => $pence],
            'balanceCarriedForward' => $balanceAfter,
            'isReversed' => false,
            ...$extra,
        ];
    }

    public function test_the_balance_comes_back_in_pounds_with_the_direct_debit(): void
    {
        $this->octopusBalance = [
            'balance' => 45962,
            'overdueBalance' => 0,
            'projectedBalance' => 19046,
            'recommendedBalanceAdjustment' => null,
            'billingOptions' => ['currentBillingPeriodStartDate' => '2026-10-30', 'currentBillingPeriodEndDate' => '2026-11-29', 'nextBillingDate' => '2026-11-30'],
            'paymentSchedules' => ['edges' => [$this->directDebit(7701, '2026-11-17')]],
        ];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetAccountBalance::class)
            ->assertOk()
            ->assertStructuredContentPath('balance_pounds', 459.62)
            ->assertStructuredContentPath('in_credit', true)
            ->assertStructuredContentPath('overdue_pounds', 0)
            ->assertStructuredContentPath('projected_balance_in_a_year_pounds', 190.46)
            ->assertStructuredContentPath('recommended_top_up_pounds', null)
            ->assertStructuredContentPath('current_billing_period.next_bill_date', '2026-11-30')
            ->assertStructuredContentPath('payment_schedules.0.method', 'DIRECT_DEBIT')
            ->assertStructuredContentPath('payment_schedules.0.amount_pounds', 77.01)
            ->assertStructuredContentPath('payment_schedules.0.frequency', 'monthly')
            ->assertStructuredContentPath('payment_schedules.0.payment_day_of_month', 7);
    }

    public function test_a_balance_in_debit_is_not_in_credit(): void
    {
        $this->octopusBalance = ['balance' => -2350, 'overdueBalance' => 1200, 'recommendedBalanceAdjustment' => 5000];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetAccountBalance::class)
            ->assertOk()
            ->assertStructuredContentPath('balance_pounds', -23.5)
            ->assertStructuredContentPath('in_credit', false)
            ->assertStructuredContentPath('overdue_pounds', 12)
            ->assertStructuredContentPath('recommended_top_up_pounds', 50)
            ->assertStructuredContentPath('payment_schedules', []);
    }

    public function test_bills_from_the_last_year_are_listed_newest_first(): void
    {
        $this->octopusBills = [
            $this->statement('466200131', '2026-10-30', '2026-09-30', '2026-10-29', 19382, 36143),
            $this->statement('456765635', '2026-09-30', '2026-08-30', '2026-09-29', 16514, 19382),
            $this->statement('100000001', '2025-10-30', '2025-09-30', '2025-10-29', 0, 1000),
        ];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetBills::class)
            ->assertOk()
            ->assertStructuredContentPath('issued_from', '2025-11-27')
            ->assertStructuredContentPath('issued_to', '2026-11-27')
            ->assertStructuredContentPath('total_bills_in_period', 2)
            ->assertStructuredContentPath('bills.0.bill_id', '466200131')
            ->assertStructuredContentPath('bills.0.type', 'statement')
            ->assertStructuredContentPath('bills.0.covers_from', '2026-09-30')
            ->assertStructuredContentPath('bills.0.opening_balance_pounds', 193.82)
            ->assertStructuredContentPath('bills.0.closing_balance_pounds', 361.43)
            ->assertStructuredContentPath('bills.0.charges_pounds', 80.33)
            ->assertStructuredContentPath('bills.0.charges_vat_pounds', 3.83)
            ->assertStructuredContentPath('bills.0.pdf_url', 'https://example.test/466200131.pdf')
            ->assertStructuredContentPath('bills.1.bill_id', '456765635');

        Saloon::assertSent(fn (Request $request) => $request instanceof RetrieveBills
            && $request->body()->get('variables')->issuedTo === '2026-11-28'
            && $request->body()->get('variables')->first === 12);
    }

    public function test_bill_limits_are_checked(): void
    {
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetBills::class, ['limit' => 51])
            ->assertHasErrors(['"limit" must be from 1 to 50.']);

        Saloon::assertNothingSent();
    }

    public function test_transactions_say_what_each_charge_covered_and_total_by_direction(): void
    {
        $this->octopusTransactions = [
            $this->transaction('Payment', '2026-11-09', 9819, 45962),
            $this->transaction('Charge', '2026-10-27', 7382, 36143, ['isExport' => false, 'consumption' => [
                'startDate' => '2026-10-01', 'endDate' => '2026-10-27', 'quantity' => '286.5800', 'unit' => 'kWh', 'usageCost' => 6259, 'supplyCharge' => 1123,
            ]]),
            [...$this->transaction('Charge', '2026-10-20', 5000, 43525), 'isReversed' => true],
            [...$this->transaction('Credit', '2026-10-20', 15000, 48525), 'title' => 'Warm Home Discount'],
        ];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetTransactions::class)
            ->assertOk()
            ->assertStructuredContentPath('posted_from', '2026-08-28')
            ->assertStructuredContentPath('more_not_shown', false)
            ->assertStructuredContentPath('total_charges_pounds', 73.82)
            ->assertStructuredContentPath('total_paid_or_credited_pounds', 248.19)
            ->assertStructuredContentPath('transactions.0.type', 'payment')
            ->assertStructuredContentPath('transactions.0.amount_pounds', 98.19)
            ->assertStructuredContentPath('transactions.0.balance_after_pounds', 459.62)
            ->assertStructuredContentPath('transactions.1.type', 'charge')
            ->assertStructuredContentPath('transactions.1.is_export', false)
            ->assertStructuredContentPath('transactions.1.usage.quantity', 286.58)
            ->assertStructuredContentPath('transactions.1.usage.unit', 'kWh')
            ->assertStructuredContentPath('transactions.1.usage.energy_pounds', 62.59)
            ->assertStructuredContentPath('transactions.1.usage.standing_charges_pounds', 11.23)
            ->assertStructuredContentPath('transactions.2.is_reversed', true)
            ->assertStructuredContentPath('transactions.3.title', 'Warm Home Discount');
    }

    public function test_transactions_are_fetched_across_pages_up_to_the_limit(): void
    {
        for ($day = 0; $day < 150; $day++) {
            $this->octopusTransactions[] = $this->transaction('Charge', CarbonImmutable::parse('2026-11-27')->subDays(intdiv($day, 2))->toDateString(), 100, 0);
        }
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetTransactions::class, ['limit' => 120])
            ->assertOk()
            ->assertStructuredContentPath('more_not_shown', true)
            ->assertStructuredContentPath('total_charges_pounds', 120);

        Saloon::assertSent(fn (Request $request) => $request instanceof RetrieveTransactions && $request->body()->get('variables')->first === 100);
        Saloon::assertSent(fn (Request $request) => $request instanceof RetrieveTransactions && $request->body()->get('variables')->first === 20);
        Saloon::mockClient()->assertSentCount(2, RetrieveTransactions::class);
    }

    public function test_queries_the_api_key_may_not_run_do_not_replace_the_token(): void
    {
        $this->fakeOctopus();
        Saloon::fake([
            ObtainKrakenToken::class => MockResponse::make(['data' => ['obtainKrakenToken' => ['token' => 'kraken-token', 'payload' => ['exp' => now()->addHour()->getTimestamp()]]]]),
            RetrieveBills::class => MockResponse::make(['errors' => [['message' => 'Unauthorized.', 'extensions' => ['errorCode' => 'KT-CT-1111']]], 'data' => ['account' => null]]),
        ]);

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetBills::class)
            ->assertHasErrors(['Octopus could not provide that just now. Try again in a moment.']);

        Saloon::mockClient()->assertSentCount(1, ObtainKrakenToken::class);
        Saloon::mockClient()->assertSentCount(1, RetrieveBills::class);
    }
}
