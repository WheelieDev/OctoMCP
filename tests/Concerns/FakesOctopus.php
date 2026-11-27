<?php

namespace Tests\Concerns;

use App\Models\Meter;
use App\Models\User;
use App\Octopus\Generated\Requests\ElectricityMeterPoints\ElectricityConsumption;
use App\Octopus\Generated\Requests\GasMeterPoints\GasConsumption;
use App\Octopus\Generated\Requests\Products\ElectricityTariffDayUnitRates;
use App\Octopus\Generated\Requests\Products\ElectricityTariffNightUnitRates;
use App\Octopus\Generated\Requests\Products\ElectricityTariffStandardUnitRates;
use App\Octopus\Generated\Requests\Products\ElectricityTariffStandingCharges;
use App\Octopus\Generated\Requests\Products\GasTariffStandardUnitRates;
use App\Octopus\Generated\Requests\Products\GasTariffStandingCharges;
use App\Octopus\Generated\Requests\Products\Product;
use App\Octopus\Generated\Requests\Products\Products;
use App\Octopus\Requests\RetrieveAccount;
use Carbon\CarbonImmutable;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Laravel\Facades\Saloon;

/**
 * A fake Octopus that answers like the real API: rates and readings are
 * filtered to the requested period, as Octopus does.
 */
trait FakesOctopus
{
    public const MPAN = '1200012345678';

    public const SERIAL = '21L1234567';

    public const ACCOUNT_NUMBER = 'A-1234ABCD';

    /** @var list<array{tariff_code: string, valid_from: string, valid_to: ?string}> */
    protected array $octopusAgreements = [];

    /** @var array<string, list<array{valid_from: string, valid_to: ?string, value: float}>> tariff code => unit rates */
    protected array $octopusUnitRates = [];

    /** @var array<string, list<array{valid_from: string, valid_to: ?string, value: float}>> two-rate tariff code => day rates */
    protected array $octopusDayRates = [];

    /** @var array<string, list<array{valid_from: string, valid_to: ?string, value: float}>> two-rate tariff code => night rates */
    protected array $octopusNightRates = [];

    /** @var array<string, list<array{valid_from: string, valid_to: ?string, value: float}>> tariff code => standing charges */
    protected array $octopusStandingCharges = [];

    /** @var list<array{start: string, value: float}> half-hourly readings */
    protected array $octopusReadings = [];

    /** @var list<array<string, mixed>> */
    protected array $octopusProducts = [];

    /** Whether the account's meter is a gas meter (with octopusGasMprn) rather than electricity. */
    protected bool $octopusMeterIsGas = false;

    protected string $octopusGasMprn = '1234567890';

    /** @var array<string, string> product code => region H tariff code */
    protected array $octopusProductTariffs = [];

    /** @var array<string, string> product code => region H Economy 7 tariff code */
    protected array $octopusProductTwoRateTariffs = [];

    protected function connectedUserWithMeter(array $meter = []): User
    {
        $user = User::factory()->create([
            'octopus_api_key' => 'sk_live_test',
            'octopus_account_number' => self::ACCOUNT_NUMBER,
        ]);

        Meter::factory()->for($user)->create([
            'point_number' => self::MPAN,
            'serial_number' => self::SERIAL,
            ...$meter,
        ]);

        return $user;
    }

    /**
     * @return list<array{start: string, value: float}>
     */
    protected function halfHourlyReadings(string $day, float $kwh): array
    {
        $readings = [];
        $start = CarbonImmutable::parse($day.' 00:00', 'Europe/London')->utc();

        for ($i = 0; $i < 48; $i++) {
            $readings[] = ['start' => $start->addMinutes(30 * $i)->toIso8601ZuluString(), 'value' => $kwh];
        }

        return $readings;
    }

    protected function fakeOctopus(): void
    {
        $rates = fn (array $table) => function (PendingRequest $request) use ($table) {
            preg_match('#-tariffs/([^/]+)/#', $request->getUrl(), $match);

            return MockResponse::make(['count' => 0, 'next' => null, 'results' => $this->overlapping(
                $table[$match[1]] ?? [],
                $request->query()->get('period_from'),
                $request->query()->get('period_to'),
            )]);
        };

        $consumption = function (PendingRequest $request) {
            $from = CarbonImmutable::parse($request->query()->get('period_from'));
            $to = CarbonImmutable::parse($request->query()->get('period_to'));

            $results = collect($this->octopusReadings)
                ->filter(fn (array $reading) => CarbonImmutable::parse($reading['start'])->betweenIncluded($from, $to->subSecond()))
                ->map(fn (array $reading) => [
                    'consumption' => $reading['value'],
                    'interval_start' => $reading['start'],
                    'interval_end' => CarbonImmutable::parse($reading['start'])->addMinutes(30)->toIso8601ZuluString(),
                ])
                ->reverse() // Octopus returns the latest first.
                ->values()
                ->all();

            return MockResponse::make(['count' => count($results), 'next' => null, 'previous' => null, 'results' => $results]);
        };

        Saloon::fake([
            RetrieveAccount::class => fn () => MockResponse::make([
                'number' => self::ACCOUNT_NUMBER,
                'properties' => [[
                    'id' => 1,
                    'moved_out_at' => null,
                    'electricity_meter_points' => $this->octopusMeterIsGas ? [] : [[
                        'mpan' => self::MPAN,
                        'is_export' => false,
                        'meters' => [['serial_number' => self::SERIAL]],
                        'agreements' => $this->octopusAgreements,
                    ]],
                    'gas_meter_points' => $this->octopusMeterIsGas ? [[
                        'mprn' => $this->octopusGasMprn,
                        'meters' => [['serial_number' => self::SERIAL]],
                        'agreements' => $this->octopusAgreements,
                    ]] : [],
                ]],
            ]),
            ElectricityConsumption::class => $consumption,
            GasConsumption::class => $consumption,
            ElectricityTariffStandardUnitRates::class => $rates($this->octopusUnitRates),
            ElectricityTariffDayUnitRates::class => $rates($this->octopusDayRates),
            ElectricityTariffNightUnitRates::class => $rates($this->octopusNightRates),
            GasTariffStandardUnitRates::class => $rates($this->octopusUnitRates),
            ElectricityTariffStandingCharges::class => $rates($this->octopusStandingCharges),
            GasTariffStandingCharges::class => $rates($this->octopusStandingCharges),
            Products::class => fn () => MockResponse::make(['count' => count($this->octopusProducts), 'next' => null, 'results' => $this->octopusProducts]),
            Product::class => function (PendingRequest $request) {
                preg_match('#/products/([^/]+)/$#', $request->getUrl(), $match);
                $code = $this->octopusProductTariffs[$match[1]] ?? null;
                $twoRateCode = $this->octopusProductTwoRateTariffs[$match[1]] ?? null;

                return MockResponse::make([
                    'code' => $match[1],
                    'single_register_electricity_tariffs' => $code === null ? [] : ['_H' => ['direct_debit_monthly' => ['code' => $code]]],
                    'dual_register_electricity_tariffs' => $twoRateCode === null ? [] : ['_H' => ['direct_debit_monthly' => ['code' => $twoRateCode]]],
                ]);
            },
        ]);
    }

    /**
     * @param  list<array{valid_from: string, valid_to: ?string, value: float}>  $rates
     * @return list<array<string, mixed>>
     */
    private function overlapping(array $rates, ?string $from, ?string $to): array
    {
        return collect($rates)
            ->filter(function (array $rate) use ($from, $to) {
                $rateFrom = CarbonImmutable::parse($rate['valid_from']);
                $rateTo = $rate['valid_to'] === null ? null : CarbonImmutable::parse($rate['valid_to']);

                return ($to === null || $rateFrom->lt(CarbonImmutable::parse($to)))
                    && ($from === null || $rateTo === null || $rateTo->gt(CarbonImmutable::parse($from)));
            })
            ->map(fn (array $rate) => [
                'value_exc_vat' => $rate['value'],
                'value_inc_vat' => $rate['value'],
                'valid_from' => $rate['valid_from'],
                'valid_to' => $rate['valid_to'],
                'payment_method' => null,
            ])
            ->reverse() // Octopus returns the latest first.
            ->values()
            ->all();
    }

    /**
     * @return list<array{valid_from: string, valid_to: string, value: float}>
     */
    protected function halfHourlyRates(string $fromUtc, int $count, callable $value): array
    {
        $rates = [];
        $start = CarbonImmutable::parse($fromUtc);

        for ($i = 0; $i < $count; $i++) {
            $slot = $start->addMinutes(30 * $i);
            $rates[] = ['valid_from' => $slot->toIso8601ZuluString(), 'valid_to' => $slot->addMinutes(30)->toIso8601ZuluString(), 'value' => (float) $value($slot, $i)];
        }

        return $rates;
    }
}
