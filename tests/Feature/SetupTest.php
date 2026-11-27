<?php

namespace Tests\Feature;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Models\User;
use App\Octopus\Generated\Requests\ElectricityMeterPoints\ElectricityConsumption;
use App\Octopus\Generated\Requests\GasMeterPoints\GasConsumption;
use App\Octopus\Requests\RetrieveAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Laravel\Facades\Saloon;
use Tests\TestCase;

class SetupTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = 'A-1234ABCD';

    private const ELECTRICITY = 'electricity:1200012345678:21L1234567';

    private const EXPORT = 'electricity:1200098765432:21L1234567';

    private const GAS = 'gas:1234567890:E6S12345678';

    /**
     * @param  array<int, array<string, mixed>>|null  $electricityMeterPoints  the current property's, defaulting to an import and an export meter
     * @param  array<string, int>  $consumptionStatuses  serial number => HTTP status of its consumption request
     * @param  array<int, string>  $serialsWithoutReadings
     */
    private function fakeOctopusAccount(
        ?array $electricityMeterPoints = null,
        array $serialsWithoutReadings = [],
        array $consumptionStatuses = [],
    ): void {
        $consumption = function (PendingRequest $request) use ($serialsWithoutReadings, $consumptionStatuses) {
            preg_match('#/meters/([^/]+)/consumption/#', $request->getUrl(), $match);
            $serial = urldecode($match[1]);

            if (isset($consumptionStatuses[$serial])) {
                return MockResponse::make([], $consumptionStatuses[$serial]);
            }

            return MockResponse::make(in_array($serial, $serialsWithoutReadings, true)
                ? ['count' => 0, 'results' => []]
                : ['count' => 48, 'results' => [['consumption' => 0.2, 'interval_start' => '2026-11-25T23:30:00Z', 'interval_end' => '2026-11-26T00:00:00Z']]]);
        };

        Saloon::fake([
            RetrieveAccount::class => MockResponse::make([
                'number' => self::ACCOUNT,
                'properties' => [
                    [
                        'id' => 1,
                        'moved_out_at' => '2023-01-01T00:00:00Z',
                        'electricity_meter_points' => [
                            ['mpan' => '1900000000001', 'is_export' => false, 'meters' => [['serial_number' => 'OLD123']]],
                        ],
                        'gas_meter_points' => [],
                    ],
                    [
                        'id' => 2,
                        'moved_out_at' => null,
                        'electricity_meter_points' => $electricityMeterPoints ?? [
                            ['mpan' => '1200012345678', 'is_export' => false, 'meters' => [['serial_number' => '21L1234567']]],
                            ['mpan' => '1200098765432', 'is_export' => true, 'meters' => [['serial_number' => '21L1234567']]],
                        ],
                        'gas_meter_points' => [
                            ['mprn' => '1234567890', 'meters' => [['serial_number' => 'E6S12345678'], ['serial_number' => '']]],
                        ],
                    ],
                ],
            ]),
            ElectricityConsumption::class => $consumption,
            GasConsumption::class => $consumption,
        ]);
    }

    /**
     * An electricity meter point whose old meter was replaced by a smart one.
     *
     * @return array<int, array<string, mixed>>
     */
    private function replacedMeterPoint(): array
    {
        return [
            ['mpan' => '1200012345678', 'is_export' => false, 'meters' => [['serial_number' => 'OLDMETER1'], ['serial_number' => '21L1234567']]],
        ];
    }

    private function connectedUser(): User
    {
        return User::factory()->create([
            'octopus_api_key' => 'sk_live_saved',
            'octopus_account_number' => self::ACCOUNT,
        ]);
    }

    public function test_first_time_users_are_sent_to_the_wizard_after_logging_in(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('settings'));

        $this->get(route('settings'))->assertRedirect(route('setup.connect'));
    }

    public function test_the_connect_step_never_shows_the_api_key(): void
    {
        $response = $this->actingAs($this->connectedUser())->get(route('setup.connect'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('setup/connect')
            ->where('hasApiKey', true)
            ->where('accountNumber', self::ACCOUNT));

        $this->assertStringNotContainsString('sk_live_saved', $response->getContent());
    }

    public function test_connecting_checks_the_details_with_octopus_and_saves_them_encrypted(): void
    {
        $this->fakeOctopusAccount();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('setup.connect.store'), [
            'octopus_api_key' => ' sk_live_new ',
            'octopus_account_number' => ' a-1234abcd ',
        ])->assertRedirect(route('setup.meters'));

        Saloon::assertSent(function (RetrieveAccount $request, $response) {
            $pending = $response->getPendingRequest();

            return $pending instanceof PendingRequest
                && $pending->getUrl() === config('services.octopus.url').'/v1/accounts/A-1234ABCD/'
                && $pending->headers()->get('Authorization') === 'Basic '.base64_encode('sk_live_new:');
        });

        $user->refresh();
        $this->assertSame('sk_live_new', $user->octopus_api_key);
        $this->assertSame(self::ACCOUNT, $user->octopus_account_number);
        $this->assertNotSame(self::ACCOUNT, $user->getRawOriginal('octopus_account_number'));
        $this->assertArrayNotHasKey('octopus_account_number', $user->toArray());
    }

    public function test_details_octopus_rejects_are_not_saved(): void
    {
        Saloon::fake([RetrieveAccount::class => MockResponse::make(['detail' => 'Invalid API key.'], 401)]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('setup.connect.store'), [
            'octopus_api_key' => 'sk_live_wrong',
            'octopus_account_number' => self::ACCOUNT,
        ])->assertSessionHasErrors('octopus_account_number');

        $this->assertFalse($user->fresh()->hasConnectedOctopus());
    }

    public function test_an_octopus_outage_is_reported_without_saving(): void
    {
        Saloon::fake([RetrieveAccount::class => MockResponse::make([], 503)]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('setup.connect.store'), [
            'octopus_api_key' => 'sk_live_new',
            'octopus_account_number' => self::ACCOUNT,
        ])->assertSessionHasErrors(['octopus_account_number' => 'We could not reach Octopus just now. Please try again in a moment.']);

        $this->assertFalse($user->fresh()->hasConnectedOctopus());
    }

    public function test_account_numbers_must_look_like_octopus_ones(): void
    {
        $this->actingAs(User::factory()->create())->post(route('setup.connect.store'), [
            'octopus_api_key' => 'sk_live_new',
            'octopus_account_number' => '12345678',
        ])->assertSessionHasErrors('octopus_account_number');

        Saloon::assertNothingSent();
    }

    public function test_a_saved_api_key_is_kept_when_left_blank(): void
    {
        $this->fakeOctopusAccount();
        $user = $this->connectedUser();

        $this->actingAs($user)->post(route('setup.connect.store'), [
            'octopus_api_key' => '',
            'octopus_account_number' => self::ACCOUNT,
        ])->assertRedirect(route('setup.meters'));

        $this->assertSame('sk_live_saved', $user->fresh()->octopus_api_key);
    }

    public function test_the_meters_step_lists_meters_at_the_current_home_all_chosen(): void
    {
        $this->fakeOctopusAccount();

        $this->actingAs($this->connectedUser())
            ->get(route('setup.meters'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('setup/meters')
                ->has('meters', 3)
                ->where('meters.1.is_export', true)
                ->where('selected', [self::ELECTRICITY, self::EXPORT, self::GAS]));
    }

    public function test_the_meters_step_needs_a_connection_first(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('setup.meters'))
            ->assertRedirect(route('setup.connect'));
    }

    public function test_the_meters_step_shows_an_outage_instead_of_redirecting(): void
    {
        Saloon::fake([RetrieveAccount::class => MockResponse::make([], 503)]);

        $this->actingAs($this->connectedUser())
            ->get(route('setup.meters'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('setup/meters')->whereNot('unavailable', null));
    }

    public function test_choosing_meters_saves_them_and_finishes_on_settings(): void
    {
        $this->fakeOctopusAccount();
        $user = $this->connectedUser();

        $this->actingAs($user)
            ->post(route('setup.meters.store'), ['meters' => [self::ELECTRICITY, self::EXPORT]])
            ->assertRedirect(route('settings'));

        $meters = $user->meters()->get();
        $this->assertSame([Fuel::Electricity, Fuel::Electricity], $meters->pluck('fuel')->all());
        $this->assertSame([false, true], $meters->pluck('is_export')->all());

        $this->get(route('settings'))->assertInertia(fn (Assert $page) => $page
            ->component('settings')
            ->where('accountNumber', self::ACCOUNT)
            ->has('meters', 2));
    }

    public function test_meters_not_on_the_octopus_account_cannot_be_saved(): void
    {
        $this->fakeOctopusAccount();
        $user = $this->connectedUser();

        $this->actingAs($user)
            ->post(route('setup.meters.store'), ['meters' => ['electricity:9999999999999:FORGED']])
            ->assertSessionHasErrors('meters');

        $this->assertSame(0, $user->meters()->count());
    }

    public function test_re_importing_replaces_the_saved_meters_and_preselects_them(): void
    {
        $this->fakeOctopusAccount();
        $user = $this->connectedUser();
        Meter::factory()->gas()->for($user)->create(['point_number' => '1234567890', 'serial_number' => 'E6S12345678']);

        $this->actingAs($user)
            ->get(route('setup.meters'))
            ->assertInertia(fn (Assert $page) => $page->where('selected', [self::GAS]));

        $this->post(route('setup.meters.store'), ['meters' => [self::ELECTRICITY]]);

        $this->assertSame(['1200012345678'], $user->meters()->get()->pluck('point_number')->all());
    }

    public function test_a_replaced_meter_is_left_out_when_another_meter_on_its_mpan_has_readings(): void
    {
        $this->fakeOctopusAccount($this->replacedMeterPoint(), serialsWithoutReadings: ['OLDMETER1']);

        $this->actingAs($this->connectedUser())
            ->get(route('setup.meters'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('meters.0.key', self::ELECTRICITY)
                ->where('meters.0.latest_reading_at', '2026-11-26T00:00:00+00:00')
                ->where('meters.1.key', self::GAS)
                ->has('meters', 2));
    }

    public function test_a_replaced_meter_cannot_be_saved(): void
    {
        $this->fakeOctopusAccount($this->replacedMeterPoint(), serialsWithoutReadings: ['OLDMETER1']);
        $user = $this->connectedUser();

        $this->actingAs($user)
            ->post(route('setup.meters.store'), ['meters' => ['electricity:1200012345678:OLDMETER1']])
            ->assertSessionHasErrors('meters');

        $this->assertSame(0, $user->meters()->count());
    }

    public function test_meters_without_smart_readings_are_all_kept_when_none_on_the_mpan_has_any(): void
    {
        $this->fakeOctopusAccount($this->replacedMeterPoint(), serialsWithoutReadings: ['OLDMETER1', '21L1234567']);

        $this->actingAs($this->connectedUser())
            ->get(route('setup.meters'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('meters', 3)
                ->where('meters.0.latest_reading_at', null)
                ->where('meters.1.latest_reading_at', null));
    }

    public function test_a_meter_whose_readings_cannot_be_checked_is_kept(): void
    {
        $this->fakeOctopusAccount($this->replacedMeterPoint(), consumptionStatuses: ['OLDMETER1' => 500]);

        $this->actingAs($this->connectedUser())
            ->get(route('setup.meters'))
            ->assertInertia(fn (Assert $page) => $page->has('meters', 3));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function economy7MeterPoint(): array
    {
        return [[
            'mpan' => '1200012345678',
            'is_export' => false,
            'meters' => [['serial_number' => '21L1234567']],
            'agreements' => [
                ['tariff_code' => 'E-1R-VAR-22-11-01-H', 'valid_from' => '2024-01-01T00:00:00Z', 'valid_to' => '2025-01-01T00:00:00Z'],
                ['tariff_code' => 'E-2R-VAR-22-11-01-H', 'valid_from' => '2025-01-01T00:00:00Z', 'valid_to' => null],
            ],
        ]];
    }

    public function test_economy_7_meters_are_flagged_with_the_default_night_hours_filled_in(): void
    {
        $this->fakeOctopusAccount($this->economy7MeterPoint());

        $this->actingAs($this->connectedUser())
            ->get(route('setup.meters'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('meters.0.is_two_rate', true)
                ->where('meters.1.is_two_rate', false)
                ->where('nightWindows', [self::ELECTRICITY => ['start' => '00:30', 'end' => '07:30']]));
    }

    public function test_night_hours_are_saved_for_economy_7_meters_only(): void
    {
        $this->fakeOctopusAccount($this->economy7MeterPoint());
        $user = $this->connectedUser();

        $this->actingAs($user)->post(route('setup.meters.store'), [
            'meters' => [self::ELECTRICITY, self::GAS],
            'night_windows' => [
                self::ELECTRICITY => ['start' => '23:00', 'end' => '06:00'],
                self::GAS => ['start' => '01:00', 'end' => '08:00'],
            ],
        ])->assertRedirect(route('settings'));

        $electricity = $user->meters()->where('fuel', 'electricity')->first();
        $this->assertSame(['23:00', '06:00'], [$electricity->night_starts_at, $electricity->night_ends_at]);
        $this->assertNull($user->meters()->where('fuel', 'gas')->first()->night_starts_at);
    }

    public function test_night_hours_must_be_on_the_hour_or_half_hour_and_differ(): void
    {
        $this->fakeOctopusAccount($this->economy7MeterPoint());

        $this->actingAs($this->connectedUser())->post(route('setup.meters.store'), [
            'meters' => [self::ELECTRICITY],
            'night_windows' => [self::ELECTRICITY => ['start' => '00:45', 'end' => '00:45']],
        ])->assertSessionHasErrors(['night_windows.'.self::ELECTRICITY.'.start', 'night_windows.'.self::ELECTRICITY.'.end']);
    }

    public function test_re_importing_fills_in_the_night_hours_already_saved(): void
    {
        $this->fakeOctopusAccount($this->economy7MeterPoint());
        $user = $this->connectedUser();
        Meter::factory()->for($user)->create(['point_number' => '1200012345678', 'serial_number' => '21L1234567', 'night_starts_at' => '22:00', 'night_ends_at' => '05:00']);

        $this->actingAs($user)
            ->get(route('setup.meters'))
            ->assertInertia(fn (Assert $page) => $page->where('nightWindows', [self::ELECTRICITY => ['start' => '22:00', 'end' => '05:00']]));
    }

    public function test_settings_show_and_change_an_electricity_meter_s_night_hours(): void
    {
        $user = $this->connectedUser();
        $meter = Meter::factory()->for($user)->create();

        $this->actingAs($user)->get(route('settings'))->assertInertia(fn (Assert $page) => $page
            ->where('meters.0.night_window', ['start' => '00:30', 'end' => '07:30', 'is_default' => true]));

        $this->patch(route('settings.meters.night-window', $meter), ['start' => '23:30', 'end' => '06:30'])
            ->assertRedirect(route('settings'));

        $this->assertSame('23:30', $meter->fresh()->night_starts_at);
        $this->get(route('settings'))->assertInertia(fn (Assert $page) => $page
            ->where('meters.0.night_window', ['start' => '23:30', 'end' => '06:30', 'is_default' => false]));
    }

    public function test_night_hours_cannot_be_set_on_someone_else_s_meter_or_a_gas_meter(): void
    {
        $user = $this->connectedUser();
        $gas = Meter::factory()->gas()->for($user)->create();
        $someoneElses = Meter::factory()->create();

        $this->actingAs($user)->patch(route('settings.meters.night-window', $someoneElses), ['start' => '23:30', 'end' => '06:30'])->assertNotFound();
        $this->patch(route('settings.meters.night-window', $gas), ['start' => '23:30', 'end' => '06:30'])->assertNotFound();

        $this->assertNull($someoneElses->fresh()->night_starts_at);
    }
}
