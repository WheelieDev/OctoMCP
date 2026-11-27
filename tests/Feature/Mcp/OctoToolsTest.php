<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\OctoServer;
use App\Mcp\Tools\CompareTariffs;
use App\Mcp\Tools\GetConsumption;
use App\Mcp\Tools\GetCost;
use App\Mcp\Tools\GetMyMeters;
use App\Mcp\Tools\GetPrices;
use App\Models\Meter;
use App\Models\User;
use App\Octopus\GraphQL\RetrieveApplicableRates;
use App\Octopus\Requests\RetrieveAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Laravel\Facades\Saloon;
use Tests\Concerns\FakesOctopus;
use Tests\TestCase;

class OctoToolsTest extends TestCase
{
    use FakesOctopus;
    use RefreshDatabase;

    private const AGILE = 'E-1R-AGILE-24-10-01-H';

    private const FIXED = 'E-1R-OE-FIX-12M-25-11-08-H';

    private const ECONOMY_7 = 'E-2R-VAR-22-11-01-H';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->parse('2026-11-27 15:10', 'Europe/London'));
    }

    /**
     * Agile until midday on 25 November, then a fixed tariff.
     */
    private function switchedTariffMidDay(): void
    {
        $this->octopusAgreements = [
            ['tariff_code' => self::AGILE, 'valid_from' => '2026-11-01T00:00:00Z', 'valid_to' => '2026-11-25T12:00:00Z'],
            ['tariff_code' => self::FIXED, 'valid_from' => '2026-11-25T12:00:00Z', 'valid_to' => null],
        ];
        $this->octopusUnitRates = [
            self::AGILE => $this->halfHourlyRates('2026-11-25T00:00:00Z', 48, fn () => 10),
            self::FIXED => [['valid_from' => '2025-12-29T00:00:00Z', 'valid_to' => null, 'value' => 20]],
        ];
        $this->octopusStandingCharges = [
            self::AGILE => [['valid_from' => '2024-09-30T23:00:00Z', 'valid_to' => null, 'value' => 50]],
            self::FIXED => [['valid_from' => '2025-12-29T00:00:00Z', 'valid_to' => null, 'value' => 60]],
        ];
        $this->octopusReadings = $this->halfHourlyReadings('2026-11-25', 0.5);
    }

    public function test_tools_tell_users_without_octopus_connected_how_to_connect(): void
    {
        OctoServer::actingAs(User::factory()->create())
            ->tool(GetMyMeters::class)
            ->assertHasErrors(['Your Octopus account is not connected to OctoMCP yet. Connect it at '.route('setup.connect').' and try again.']);
    }

    public function test_get_my_meters_lists_meters_with_their_current_tariff(): void
    {
        $this->switchedTariffMidDay();
        $this->fakeOctopus();
        $user = $this->connectedUserWithMeter();

        OctoServer::actingAs($user)->tool(GetMyMeters::class)
            ->assertOk()
            ->assertStructuredContentPath('meters.0.meter_id', $user->meters()->first()->id)
            ->assertStructuredContentPath('meters.0.direction', 'import')
            ->assertStructuredContentPath('meters.0.meter_point_number', self::MPAN)
            ->assertStructuredContentPath('meters.0.current_tariff.tariff_code', self::FIXED)
            ->assertStructuredContentPath('meters.0.current_tariff.product_code', 'OE-FIX-12M-25-11-08')
            ->assertStructuredContentPath('meters.0.current_tariff.region', 'H');
    }

    public function test_get_consumption_totals_readings_in_order(): void
    {
        $this->switchedTariffMidDay();
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetConsumption::class, ['from' => '2026-11-25', 'to' => '2026-11-25', 'group_by' => 'half_hour'])
            ->assertOk()
            ->assertStructuredContentPath('total', 24)
            ->assertStructuredContentCount(48, 'readings')
            ->assertStructuredContentPath('readings.0.start', '2026-11-25T00:00:00+00:00');
    }

    public function test_get_consumption_limits_half_hourly_ranges(): void
    {
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetConsumption::class, ['from' => '2026-11-01', 'to' => '2026-11-25', 'group_by' => 'half_hour'])
            ->assertHasErrors(['Choose a period of at most 7 days.']);

        Saloon::assertNothingSent();
    }

    public function test_tools_name_the_allowed_choices_when_given_another(): void
    {
        $this->fakeOctopus();
        $user = $this->connectedUserWithMeter();

        OctoServer::actingAs($user)->tool(GetConsumption::class, ['group_by' => 'year'])
            ->assertHasErrors(['"group_by" must be half_hour, hour, day, week or month.']);

        OctoServer::actingAs($user)->tool(GetCost::class, ['gas_unit' => 'litres'])
            ->assertHasErrors(['"gas_unit" must be m3 or kwh.']);

        Saloon::assertNothingSent();
    }

    public function test_get_cost_prices_each_half_hour_on_the_tariff_in_force_then(): void
    {
        $this->switchedTariffMidDay();
        $this->fakeOctopus();

        // 24 half-hours of 0.5 kWh at 10p on Agile, 24 at 20p on the fixed
        // tariff, and the Agile standing charge (in force at the start of the day).
        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetCost::class, ['from' => '2026-11-25', 'to' => '2026-11-25'])
            ->assertOk()
            ->assertStructuredContentPath('kind', 'cost')
            ->assertStructuredContentPath('kwh', 24)
            ->assertStructuredContentPath('energy_pounds', 3.6)
            ->assertStructuredContentPath('standing_charges_pounds', 0.5)
            ->assertStructuredContentPath('total_pounds', 4.1)
            ->assertStructuredContentPath('average_pence_per_kwh', 15)
            ->assertStructuredContentCount(2, 'tariffs')
            ->assertStructuredContentPath('days.0.date', '2026-11-25');
    }

    public function test_get_cost_says_which_days_have_no_readings_yet(): void
    {
        $this->switchedTariffMidDay();
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetCost::class, ['from' => '2026-11-25', 'to' => '2026-11-26'])
            ->assertOk()
            ->assertStructuredContentPath('days.1.date', '2026-11-26')
            ->assertStructuredContentPath('days.1.kwh', 0)
            ->assertSee('Octopus has no readings yet for 2026-11-26, so only the standing charge is counted for that day.');
    }

    public function test_get_cost_reports_earnings_for_an_export_meter_without_standing_charges(): void
    {
        $this->switchedTariffMidDay();
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter(['is_export' => true]))
            ->tool(GetCost::class, ['from' => '2026-11-25', 'to' => '2026-11-25'])
            ->assertOk()
            ->assertStructuredContentPath('kind', 'earnings')
            ->assertStructuredContentPath('standing_charges_pounds', 0)
            ->assertStructuredContentPath('total_pounds', 3.6);
    }

    /**
     * Standard variable Economy 7: 10p at night, 30p by day, 50p a day standing.
     */
    private function onEconomy7(): void
    {
        $this->octopusAgreements = [['tariff_code' => self::ECONOMY_7, 'valid_from' => '2026-11-01T00:00:00Z', 'valid_to' => null]];
        $this->octopusDayRates = [self::ECONOMY_7 => [['valid_from' => '2026-09-30T23:00:00Z', 'valid_to' => null, 'value' => 30]]];
        $this->octopusNightRates = [self::ECONOMY_7 => [['valid_from' => '2026-09-30T23:00:00Z', 'valid_to' => null, 'value' => 10]]];
        $this->octopusStandingCharges = [self::ECONOMY_7 => [['valid_from' => '2026-09-30T23:00:00Z', 'valid_to' => null, 'value' => 50]]];
        $this->octopusReadings = $this->halfHourlyReadings('2026-11-25', 0.5);
        $this->fakeOctopus();
    }

    public function test_get_cost_prices_economy_7_with_the_default_night_hours_and_says_so(): void
    {
        $this->onEconomy7();

        // 00:30 to 07:30 GMT: 14 half-hours at 10p, the other 34 at 30p, plus 50p.
        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetCost::class, ['from' => '2026-11-25', 'to' => '2026-11-25'])
            ->assertOk()
            ->assertStructuredContentPath('economy_7.night_kwh', 7)
            ->assertStructuredContentPath('economy_7.day_kwh', 17)
            ->assertStructuredContentPath('economy_7.night_window.start', '00:30')
            ->assertStructuredContentPath('economy_7.night_window.is_default', true)
            ->assertStructuredContentPath('energy_pounds', 5.8)
            ->assertStructuredContentPath('total_pounds', 6.3)
            ->assertSee('Night hours were assumed to be 00:30 to 07:30 GMT');
    }

    public function test_economy_7_uses_the_night_hours_octopus_bills(): void
    {
        $this->onEconomy7();
        $this->octopusApplicableRates = $this->economy7ApplicableRates('2026-11-20', 10, '22:00', '06:00');

        // Octopus bills 22:00 to 06:00: 16 half-hours at night at 10p, 32 by day at 30p, plus 50p.
        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetCost::class, ['from' => '2026-11-25', 'to' => '2026-11-25'])
            ->assertOk()
            ->assertStructuredContentPath('economy_7.night_kwh', 8)
            ->assertStructuredContentPath('total_pounds', 6.1)
            ->assertStructuredContentPath('economy_7.night_window.start', '22:00')
            ->assertStructuredContentPath('economy_7.night_window.end', '06:00')
            ->assertStructuredContentPath('economy_7.night_window.is_default', false)
            ->assertSee('octopus: the times Octopus bills')
            ->assertDontSee('Night hours were assumed');

        Saloon::assertSent(fn (Request $request) => $request instanceof RetrieveApplicableRates
            && $request->body()->get('variables')->mpxn === self::MPAN
            && $request->body()->get('variables')->startAt === '2026-11-25T00:00:00Z'
            && $request->body()->get('variables')->endAt === '2026-11-27T00:00:00Z');
    }

    public function test_economy_7_night_hours_from_octopus_are_cached(): void
    {
        $this->onEconomy7();
        $this->octopusApplicableRates = $this->economy7ApplicableRates('2026-11-20', 10, '23:30', '06:30');
        $user = $this->connectedUserWithMeter();

        OctoServer::actingAs($user)->tool(GetMyMeters::class)
            ->assertStructuredContentPath('meters.0.economy_7_night_window.start', '23:30');
        OctoServer::actingAs($user)->tool(GetPrices::class)
            ->assertStructuredContentPath('economy_7_night_window.start', '23:30');

        Saloon::mockClient()->assertSentCount(1, RetrieveApplicableRates::class);
    }

    public function test_economy_7_falls_back_to_the_default_night_hours_when_octopus_cannot_say(): void
    {
        $this->onEconomy7();
        Saloon::fake([
            ...$this->currentFakes(),
            RetrieveApplicableRates::class => MockResponse::make(['errors' => [['message' => 'Unauthorized.', 'extensions' => ['errorCode' => 'KT-CT-1111']]]]),
        ]);

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetCost::class, ['from' => '2026-11-25', 'to' => '2026-11-25'])
            ->assertOk()
            ->assertStructuredContentPath('economy_7.night_kwh', 7)
            ->assertStructuredContentPath('economy_7.night_window.is_default', true)
            ->assertSee('Night hours were assumed to be 00:30 to 07:30 GMT');
    }

    public function test_one_rate_meters_do_not_ask_octopus_for_night_hours(): void
    {
        $this->switchedTariffMidDay();
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetMyMeters::class)
            ->assertOk()
            ->assertStructuredContentPath('meters.0.economy_7_night_window', null);

        Saloon::mockClient()->assertSentCount(0, RetrieveApplicableRates::class);
    }

    public function test_get_prices_shows_economy_7_day_and_night_rates_with_their_hours(): void
    {
        $this->onEconomy7();

        // From 15:00 today to the end of tomorrow.
        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetPrices::class)
            ->assertOk()
            ->assertStructuredContentPath('economy_7_night_window.start', '00:30')
            ->assertStructuredContentPath('prices', [
                ['from' => '2026-11-27T15:00:00+00:00', 'to' => '2026-11-28T00:30:00+00:00', 'pence_per_kwh' => 30],
                ['from' => '2026-11-28T00:30:00+00:00', 'to' => '2026-11-28T07:30:00+00:00', 'pence_per_kwh' => 10],
                ['from' => '2026-11-28T07:30:00+00:00', 'to' => '2026-11-29T00:00:00+00:00', 'pence_per_kwh' => 30],
            ]);
    }

    public function test_compare_tariffs_works_for_economy_7_and_includes_economy_7_alternatives(): void
    {
        $this->onEconomy7();
        $this->octopusProducts = [
            ['code' => 'VAR-22-11-01', 'display_name' => 'Flexible Octopus', 'direction' => 'IMPORT', 'is_prepay' => false, 'is_business' => false, 'is_variable' => true, 'brand' => 'OCTOPUS_ENERGY'],
        ];
        $this->octopusProductTariffs = ['VAR-22-11-01' => 'E-1R-VAR-22-11-01-H'];
        $this->octopusProductTwoRateTariffs = ['VAR-22-11-01' => self::ECONOMY_7];
        $this->octopusUnitRates = ['E-1R-VAR-22-11-01-H' => [['valid_from' => '2026-09-30T23:00:00Z', 'valid_to' => null, 'value' => 25]]];
        $this->octopusStandingCharges += ['E-1R-VAR-22-11-01-H' => [['valid_from' => '2026-09-30T23:00:00Z', 'valid_to' => null, 'value' => 50]]];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(CompareTariffs::class, ['from' => '2026-11-25', 'to' => '2026-11-25'])
            ->assertOk()
            ->assertStructuredContentPath('actual.total_pounds', 6.3)
            // Cheapest first: the Economy 7 version they are on, then single
            // rate at 24 kWh at 25p plus 50p.
            ->assertStructuredContentPath('alternatives.0.name', 'Flexible Octopus (Economy 7)')
            ->assertStructuredContentPath('alternatives.0.is_current', true)
            ->assertStructuredContentPath('alternatives.0.difference_pounds', 0)
            ->assertStructuredContentPath('alternatives.0.rates', 'day and night')
            ->assertStructuredContentPath('alternatives.1.name', 'Flexible Octopus')
            ->assertStructuredContentPath('alternatives.1.total_pounds', 6.5);
    }

    public function test_get_cost_converts_gas_from_cubic_metres(): void
    {
        $this->octopusAgreements = [['tariff_code' => 'G-1R-VAR-22-11-01-H', 'valid_from' => '2026-11-01T00:00:00Z', 'valid_to' => null]];
        $this->octopusUnitRates = ['G-1R-VAR-22-11-01-H' => [['valid_from' => '2026-01-01T00:00:00Z', 'valid_to' => null, 'value' => 10]]];
        $this->octopusStandingCharges = ['G-1R-VAR-22-11-01-H' => [['valid_from' => '2026-01-01T00:00:00Z', 'valid_to' => null, 'value' => 30]]];
        $this->octopusReadings = [['start' => '2026-11-25T08:00:00Z', 'value' => 1.0]];
        $this->octopusMeterIsGas = true;
        $this->fakeOctopus();

        $user = $this->connectedUserWithMeter(['fuel' => 'gas', 'point_number' => $this->octopusGasMprn]);

        OctoServer::actingAs($user)
            ->tool(GetCost::class, ['from' => '2026-11-25', 'to' => '2026-11-25'])
            ->assertOk()
            ->assertStructuredContentPath('kwh', 11.22)
            ->assertStructuredContentPath('total_pounds', 1.42);

        OctoServer::actingAs($user)
            ->tool(GetCost::class, ['from' => '2026-11-25', 'to' => '2026-11-25', 'gas_unit' => 'kwh'])
            ->assertStructuredContentPath('kwh', 1)
            ->assertStructuredContentPath('total_pounds', 0.4);
    }

    public function test_get_prices_lists_upcoming_prices_and_finds_the_cheapest_block(): void
    {
        $this->octopusAgreements = [['tariff_code' => self::AGILE, 'valid_from' => '2026-11-01T00:00:00Z', 'valid_to' => null]];
        // From 15:00 today to the end of tomorrow; 1p from 02:00 to 04:00 tomorrow.
        $this->octopusUnitRates = [self::AGILE => $this->halfHourlyRates('2026-11-27T15:00:00Z', 66, fn ($slot) => $slot->hour >= 2 && $slot->hour < 4 && $slot->day === 28 ? 1 : 25)];
        $this->octopusStandingCharges = [self::AGILE => [['valid_from' => '2024-09-30T23:00:00Z', 'valid_to' => null, 'value' => 59.26]]];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetPrices::class, ['cheapest_block_hours' => 2])
            ->assertOk()
            ->assertStructuredContentPath('tariff_code', self::AGILE)
            ->assertStructuredContentPath('from', '2026-11-27T15:00:00+00:00')
            ->assertStructuredContentPath('standing_charge_pence_per_day', 59.26)
            ->assertStructuredContentPath('lowest_pence_per_kwh', 1)
            ->assertStructuredContentPath('cheapest_block.from', '2026-11-28T02:00:00+00:00')
            ->assertStructuredContentPath('cheapest_block.to', '2026-11-28T04:00:00+00:00')
            ->assertStructuredContentPath('cheapest_block.average_pence_per_kwh', 1)
            ->assertStructuredContentCount(3, 'prices')
            ->assertStructuredContentPath('prices.1', ['from' => '2026-11-28T02:00:00+00:00', 'to' => '2026-11-28T04:00:00+00:00', 'pence_per_kwh' => 1]);
    }

    public function test_compare_tariffs_costs_real_usage_on_current_octopus_tariffs(): void
    {
        $this->octopusAgreements = [['tariff_code' => self::FIXED, 'valid_from' => '2025-12-29T00:00:00Z', 'valid_to' => null]];
        $this->octopusReadings = $this->halfHourlyReadings('2026-11-25', 0.5);
        $this->octopusProducts = [
            ['code' => 'AGILE-24-10-01', 'display_name' => 'Agile Octopus', 'direction' => 'IMPORT', 'is_prepay' => false, 'is_business' => false, 'is_variable' => true, 'brand' => 'OCTOPUS_ENERGY'],
            ['code' => 'OE-FIX-12M-26-11-27', 'display_name' => 'Octopus 12M Fixed', 'direction' => 'IMPORT', 'is_prepay' => false, 'is_business' => false, 'is_variable' => false, 'brand' => 'OCTOPUS_ENERGY'],
            ['code' => 'GO-VAR-22-10-14', 'display_name' => 'Octopus Go', 'direction' => 'IMPORT', 'is_prepay' => false, 'is_business' => false, 'is_variable' => true, 'brand' => 'OCTOPUS_ENERGY'],
            ['code' => 'ZERO-IMPORT-60M-25-01-01', 'display_name' => 'Zero Bills', 'direction' => 'IMPORT', 'is_prepay' => false, 'is_business' => false, 'is_variable' => false, 'brand' => 'OCTOPUS_ENERGY'],
            ['code' => 'COOP-VAR-23-04-01', 'display_name' => 'Co-op Flexible', 'direction' => 'IMPORT', 'is_prepay' => false, 'is_business' => false, 'is_variable' => true, 'brand' => 'COOP_ENERGY'],
            ['code' => 'PREPAY-VAR-18-09-21', 'display_name' => 'Key and Card', 'direction' => 'IMPORT', 'is_prepay' => true, 'is_business' => false, 'is_variable' => true, 'brand' => 'OCTOPUS_ENERGY'],
            ['code' => 'OUTGOING-VAR-24-10-26', 'display_name' => 'Outgoing', 'direction' => 'EXPORT', 'is_prepay' => false, 'is_business' => false, 'is_variable' => true, 'brand' => 'OCTOPUS_ENERGY'],
        ];
        $this->octopusProductTariffs = [
            'AGILE-24-10-01' => self::AGILE,
            'OE-FIX-12M-26-11-27' => 'E-1R-OE-FIX-12M-26-11-27-H',
            'GO-VAR-22-10-14' => 'E-1R-GO-VAR-22-10-14-H',
        ];
        $this->octopusUnitRates = [
            self::FIXED => [['valid_from' => '2025-12-29T00:00:00Z', 'valid_to' => null, 'value' => 20]],
            self::AGILE => $this->halfHourlyRates('2026-11-25T00:00:00Z', 48, fn () => 10),
            // Launched today, after the period compared.
            'E-1R-OE-FIX-12M-26-11-27-H' => [['valid_from' => '2026-11-27T00:00:00Z', 'valid_to' => null, 'value' => 15]],
            // 5p from 00:30 to 05:30, 30p otherwise.
            'E-1R-GO-VAR-22-10-14-H' => [
                ['valid_from' => '2026-11-24T05:30:00Z', 'valid_to' => '2026-11-25T00:30:00Z', 'value' => 30],
                ['valid_from' => '2026-11-25T00:30:00Z', 'valid_to' => '2026-11-25T05:30:00Z', 'value' => 5],
                ['valid_from' => '2026-11-25T05:30:00Z', 'valid_to' => '2026-11-26T00:30:00Z', 'value' => 30],
            ],
        ];
        $this->octopusStandingCharges = [
            self::FIXED => [['valid_from' => '2025-12-29T00:00:00Z', 'valid_to' => null, 'value' => 60]],
            self::AGILE => [['valid_from' => '2024-09-30T23:00:00Z', 'valid_to' => null, 'value' => 50]],
            'E-1R-OE-FIX-12M-26-11-27-H' => [['valid_from' => '2026-11-27T00:00:00Z', 'valid_to' => null, 'value' => 40]],
            'E-1R-GO-VAR-22-10-14-H' => [['valid_from' => '2024-01-01T00:00:00Z', 'valid_to' => null, 'value' => 55]],
        ];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(CompareTariffs::class, ['from' => '2026-11-25', 'to' => '2026-11-25'])
            ->assertOk()
            // Actually paid: 24 kWh at 20p plus a 60p standing charge.
            ->assertStructuredContentPath('actual.total_pounds', 5.4)
            ->assertStructuredContentCount(3, 'alternatives')
            // Agile: 24 kWh at 10p plus 50p.
            ->assertStructuredContentPath('alternatives.0.product_code', 'AGILE-24-10-01')
            ->assertStructuredContentPath('alternatives.0.total_pounds', 2.9)
            ->assertStructuredContentPath('alternatives.0.difference_pounds', -2.5)
            ->assertStructuredContentPath('alternatives.0.estimated_from_current_prices', false)
            // The new fixed tariff, priced from today's 15p and 40p.
            ->assertStructuredContentPath('alternatives.1.product_code', 'OE-FIX-12M-26-11-27')
            ->assertStructuredContentPath('alternatives.1.total_pounds', 4)
            ->assertStructuredContentPath('alternatives.1.estimated_from_current_prices', true)
            // Go: 10 half-hours at 5p and 38 at 30p, plus 55p.
            ->assertStructuredContentPath('alternatives.2.product_code', 'GO-VAR-22-10-14')
            ->assertStructuredContentPath('alternatives.2.total_pounds', 6.5)
            ->assertStructuredContentPath('alternatives.2.needs_specific_equipment', true);
    }

    public function test_users_cannot_reach_someone_else_s_meter(): void
    {
        $this->switchedTariffMidDay();
        $this->fakeOctopus();
        $someoneElsesMeter = Meter::factory()->create();

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetCost::class, ['meter_id' => $someoneElsesMeter->id])
            ->assertHasErrors(["You have no meter with ID {$someoneElsesMeter->id}. Use get_my_meters to list your meters."]);
    }

    public function test_octopus_rejecting_the_saved_key_is_explained(): void
    {
        Saloon::fake([RetrieveAccount::class => MockResponse::make(['detail' => 'Invalid API key.'], 401)]);

        OctoServer::actingAs($this->connectedUserWithMeter())
            ->tool(GetMyMeters::class)
            ->assertHasErrors(['Octopus rejected the saved API key. Update it at '.route('setup.connect').' and try again.']);
    }
}
