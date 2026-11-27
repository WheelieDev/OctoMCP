<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\OctoServer;
use App\Mcp\Tools\GetLiveUsage;
use App\Octopus\GraphQL\ObtainKrakenToken;
use App\Octopus\GraphQL\RetrieveSmartDevices;
use App\Octopus\GraphQL\SmartMeterTelemetry;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;
use Tests\Concerns\FakesOctopus;
use Tests\TestCase;

class LiveUsageTest extends TestCase
{
    use FakesOctopus;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-27 15:10:00', 'Europe/London'));
    }

    /**
     * One reading a minute for the last hour: 1.2 kW, so 20 Wh a minute at 0.5p.
     */
    private function lastHourOfTelemetry(): void
    {
        $start = CarbonImmutable::now()->utc()->subHour();

        for ($minute = 0; $minute <= 60; $minute++) {
            $this->octopusTelemetry[] = [
                'readAt' => $start->addMinutes($minute)->toIso8601String(),
                'consumption' => (string) (12345000 + 20 * $minute),
                'export' => '0',
                'demand' => '1200.0',
                'consumptionDelta' => '20.0',
                'costDeltaWithTax' => '0.5',
            ];
        }
    }

    public function test_the_latest_reading_has_the_power_drawn_now(): void
    {
        $this->lastHourOfTelemetry();
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class)
            ->assertOk()
            ->assertStructuredContentPath('latest.read_at', '2026-11-27T15:10:00+00:00')
            ->assertStructuredContentPath('latest.seconds_ago', 0)
            ->assertStructuredContentPath('latest.is_stale', false)
            ->assertStructuredContentPath('latest.demand_watts', 1200)
            ->assertStructuredContentPath('latest.meter_reading_kwh', 12346.2);

        Saloon::assertSent(fn (Request $request, Response $response) => $request instanceof SmartMeterTelemetry
            && $response->getPendingRequest()->headers()->get('Authorization') === 'kraken-token'
            && $request->body()->get('variables')->deviceId === self::SMART_DEVICE_ID);
    }

    public function test_a_latest_reading_from_long_ago_is_marked_stale(): void
    {
        $this->octopusTelemetry = [['readAt' => '2026-11-27T14:00:00+00:00', 'consumption' => '1000', 'demand' => '300']];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class)
            ->assertOk()
            ->assertStructuredContentPath('latest.seconds_ago', 4200)
            ->assertStructuredContentPath('latest.is_stale', true);
    }

    public function test_recent_minutes_are_totalled_in_kwh_and_pence(): void
    {
        $this->lastHourOfTelemetry();
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class, ['minutes' => 30])
            ->assertOk()
            ->assertStructuredContentPath('grouping', 'minute')
            ->assertStructuredContentPath('from', '2026-11-27T14:40:00+00:00')
            ->assertStructuredContentPath('total_kwh', 0.62)
            ->assertStructuredContentPath('total_cost_pence', 15.5)
            ->assertStructuredContentPath('readings.0.read_at', '2026-11-27T14:40:00+00:00')
            ->assertStructuredContentPath('readings.0.kwh', 0.02)
            ->assertStructuredContentPath('readings.0.cost_pence', 0.5)
            ->assertStructuredContentPath('readings.0.demand_watts', 1200);

        Saloon::assertSent(fn (Request $request) => $request instanceof SmartMeterTelemetry
            && $request->body()->get('variables')->grouping === 'ONE_MINUTE'
            && $request->body()->get('variables')->start === '2026-11-27T14:40:00Z');
    }

    public function test_ranges_too_long_for_the_grouping_are_refused(): void
    {
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class, ['minutes' => 120, 'grouping' => 'ten_seconds'])
            ->assertHasErrors(['With grouping ten_seconds, "minutes" must be from 1 to 60.']);

        Saloon::assertNothingSent();
    }

    public function test_users_without_a_home_mini_are_told_what_they_need(): void
    {
        $this->octopusSmartDeviceId = null;
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class)
            ->assertHasErrors(['They need an Octopus Home Mini paired with the smart meter']);

        Saloon::mockClient()->assertSentCount(0, SmartMeterTelemetry::class);
    }

    public function test_a_home_mini_that_has_sent_nothing_is_reported_the_same_way(): void
    {
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class)
            ->assertHasErrors(['They need an Octopus Home Mini paired with the smart meter']);
    }

    public function test_octopus_rate_limiting_is_explained(): void
    {
        $this->octopusTelemetryErrors = [['message' => 'Too many requests.', 'extensions' => ['errorCode' => 'KT-GB-4042']]];
        $this->fakeOctopus();

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class)
            ->assertHasErrors(['Octopus is limiting how often live readings can be fetched. Wait a minute and try again.']);
    }

    public function test_the_kraken_token_and_device_are_reused_between_calls(): void
    {
        $this->lastHourOfTelemetry();
        $this->fakeOctopus();
        $user = $this->connectedUserWithMeter();

        OctoServer::actingAs($user)->tool(GetLiveUsage::class)->assertOk();
        OctoServer::actingAs($user)->tool(GetLiveUsage::class, ['minutes' => 5])->assertOk();

        Saloon::mockClient()->assertSentCount(1, ObtainKrakenToken::class);
        Saloon::mockClient()->assertSentCount(1, RetrieveSmartDevices::class);
        Saloon::mockClient()->assertSentCount(2, SmartMeterTelemetry::class);
    }

    public function test_an_expired_kraken_token_is_replaced_once(): void
    {
        $this->lastHourOfTelemetry();
        $this->fakeOctopus();
        $telemetryCalls = 0;

        Saloon::fake([
            ObtainKrakenToken::class => fn () => MockResponse::make(['data' => ['obtainKrakenToken' => [
                'token' => 'kraken-token',
                'payload' => ['exp' => now()->addHour()->getTimestamp()],
            ]]]),
            SmartMeterTelemetry::class => function () use (&$telemetryCalls) {
                return ++$telemetryCalls === 1
                    ? MockResponse::make(['errors' => [['message' => 'Signature of the JWT has expired.', 'extensions' => ['errorCode' => 'KT-CT-1124']]]])
                    : MockResponse::make(['data' => ['smartMeterTelemetry' => array_slice($this->octopusTelemetry, -1)]]);
            },
            RetrieveSmartDevices::class => MockResponse::make(['data' => ['account' => ['electricityAgreements' => [['meterPoint' => [
                'mpan' => self::MPAN,
                'meters' => [['serialNumber' => self::SERIAL, 'smartImportElectricityMeter' => ['deviceId' => self::SMART_DEVICE_ID]]],
            ]]], 'gasAgreements' => []]]]),
        ]);

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class)
            ->assertOk()
            ->assertStructuredContentPath('latest.demand_watts', 1200);

        Saloon::mockClient()->assertSentCount(2, ObtainKrakenToken::class);
        Saloon::mockClient()->assertSentCount(2, SmartMeterTelemetry::class);
    }

    public function test_a_rejected_api_key_points_the_user_to_setup(): void
    {
        Saloon::fake([
            ObtainKrakenToken::class => MockResponse::make(['errors' => [['message' => 'Invalid data.', 'extensions' => ['errorCode' => 'KT-CT-1139']]], 'data' => ['obtainKrakenToken' => null]]),
        ]);

        OctoServer::actingAs($this->connectedUserWithMeter())->tool(GetLiveUsage::class)
            ->assertHasErrors(['Octopus rejected the saved API key. Update it at '.route('setup.connect').' and try again.']);
    }
}
