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
use App\Octopus\GraphQL\ObtainKrakenToken;
use App\Octopus\GraphQL\RetrieveApplicableRates;
use App\Octopus\GraphQL\RetrieveBalance;
use App\Octopus\GraphQL\RetrieveBills;
use App\Octopus\GraphQL\RetrieveSmartDevices;
use App\Octopus\GraphQL\RetrieveTransactions;
use App\Octopus\GraphQL\SmartMeterTelemetry;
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

    public const SMART_DEVICE_ID = '00-11-22-33-44-55-66-77';

    /** The ESME or GSME device ID Octopus has for the meter, or null for none. */
    protected ?string $octopusSmartDeviceId = self::SMART_DEVICE_ID;

    /** @var list<array<string, mixed>> Home Mini telemetry, oldest first, as SmartMeterTelemetryType fields */
    protected array $octopusTelemetry = [];

    /** @var list<array<string, mixed>> GraphQL errors smartMeterTelemetry answers with, if any */
    protected array $octopusTelemetryErrors = [];

    /** @var list<array{value: string, validFrom: string, validTo: string}> rates Octopus bills the meter at, as applicableRates nodes */
    protected array $octopusApplicableRates = [];

    /** @var array<string, mixed> the account fields RetrieveBalance asks for */
    protected array $octopusBalance = [];

    /** @var list<array<string, mixed>> bills, newest first, as BillInterface fields */
    protected array $octopusBills = [];

    /** @var list<array<string, mixed>> transactions, newest first, as TransactionType fields */
    protected array $octopusTransactions = [];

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
     * Economy 7 rates as Octopus bills them: the night rate between the GMT
     * times each night, the day rate the rest of the time, over the days.
     *
     * @return list<array{value: string, validFrom: string, validTo: string}>
     */
    protected function economy7ApplicableRates(string $firstDay, int $days, string $nightStart, string $nightEnd, float $day = 30, float $night = 10): array
    {
        $first = CarbonImmutable::parse("{$firstDay} 00:00", 'UTC');
        $rates = [];
        $dayFrom = $first->subDay();

        // Each night starts on its day and ends then or the next morning, with the day rate between nights.
        for ($i = -1; $i <= $days; $i++) {
            $starts = $first->addDays($i)->setTimeFromTimeString($nightStart);
            $ends = $first->addDays($i)->setTimeFromTimeString($nightEnd);
            $ends = $ends->lte($starts) ? $ends->addDay() : $ends;

            $rates[] = ['value' => (string) $day, 'validFrom' => $dayFrom->toIso8601String(), 'validTo' => $starts->toIso8601String()];
            $rates[] = ['value' => (string) $night, 'validFrom' => $starts->toIso8601String(), 'validTo' => $ends->toIso8601String()];
            $dayFrom = $ends;
        }

        return $rates;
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
        Saloon::fake($this->currentFakes());
    }

    /**
     * The responses fakeOctopus uses, so a test can replace one of them.
     *
     * @return array<class-string, mixed>
     */
    protected function currentFakes(): array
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

        return [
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
            ObtainKrakenToken::class => fn () => MockResponse::make(['data' => ['obtainKrakenToken' => [
                'token' => 'kraken-token',
                'payload' => ['exp' => now()->addHour()->getTimestamp()],
            ]]]),
            RetrieveSmartDevices::class => fn () => MockResponse::make(['data' => ['account' => [
                'electricityAgreements' => $this->octopusMeterIsGas ? [] : [['meterPoint' => [
                    'mpan' => self::MPAN,
                    'meters' => [[
                        'serialNumber' => self::SERIAL,
                        'smartImportElectricityMeter' => $this->octopusSmartDeviceId === null ? null : ['deviceId' => $this->octopusSmartDeviceId],
                        'smartExportElectricityMeter' => null,
                    ]],
                ]]],
                'gasAgreements' => $this->octopusMeterIsGas ? [['meterPoint' => [
                    'mprn' => $this->octopusGasMprn,
                    'meters' => [[
                        'serialNumber' => self::SERIAL,
                        'smartGasMeter' => $this->octopusSmartDeviceId === null ? null : ['deviceId' => $this->octopusSmartDeviceId],
                    ]],
                ]]] : [],
            ]]]),
            RetrieveApplicableRates::class => function (PendingRequest $request) {
                $variables = (array) $request->body()->get('variables');
                $start = CarbonImmutable::parse($variables['startAt']);
                $end = CarbonImmutable::parse($variables['endAt']);

                // Octopus clips each rate to the requested range.
                return MockResponse::make(['data' => ['applicableRates' => ['edges' => collect($this->octopusApplicableRates)
                    ->filter(fn (array $rate) => CarbonImmutable::parse($rate['validFrom'])->lt($end) && CarbonImmutable::parse($rate['validTo'])->gt($start))
                    ->map(fn (array $rate) => ['node' => [
                        'value' => $rate['value'],
                        'validFrom' => CarbonImmutable::parse($rate['validFrom'])->max($start)->toIso8601String(),
                        'validTo' => CarbonImmutable::parse($rate['validTo'])->min($end)->toIso8601String(),
                    ]])
                    ->values()
                    ->all()]]]);
            },
            RetrieveBalance::class => fn () => MockResponse::make(['data' => ['account' => $this->octopusBalance]]),
            RetrieveBills::class => function (PendingRequest $request) {
                $variables = (array) $request->body()->get('variables');

                $bills = collect($this->octopusBills)
                    ->filter(fn (array $bill) => $bill['issuedDate'] >= $variables['issuedFrom'] && $bill['issuedDate'] < $variables['issuedTo'])
                    ->values();

                return MockResponse::make(['data' => ['account' => ['bills' => [
                    'totalCount' => $bills->count(),
                    'edges' => $bills->take($variables['first'])->map(fn (array $bill) => ['node' => $bill])->all(),
                ]]]]);
            },
            RetrieveTransactions::class => function (PendingRequest $request) {
                $variables = (array) $request->body()->get('variables');
                $offset = isset($variables['after']) ? (int) base64_decode($variables['after']) : 0;

                $transactions = collect($this->octopusTransactions)
                    ->filter(fn (array $transaction) => $transaction['postedDate'] >= $variables['postedFrom'] && $transaction['postedDate'] < $variables['postedTo'])
                    ->values();
                $page = $transactions->slice($offset, $variables['first'])->values();
                $hasNextPage = $offset + $page->count() < $transactions->count();

                return MockResponse::make(['data' => ['account' => ['transactions' => [
                    'pageInfo' => ['hasNextPage' => $hasNextPage, 'endCursor' => $hasNextPage ? base64_encode((string) ($offset + $page->count())) : null],
                    'edges' => $page->map(fn (array $transaction) => ['node' => $transaction])->all(),
                ]]]]);
            },
            SmartMeterTelemetry::class => function (PendingRequest $request) {
                if ($this->octopusTelemetryErrors !== []) {
                    return MockResponse::make(['errors' => $this->octopusTelemetryErrors, 'data' => ['smartMeterTelemetry' => null]]);
                }

                $variables = (array) $request->body()->get('variables');

                if (($variables['deviceId'] ?? null) !== $this->octopusSmartDeviceId) {
                    return MockResponse::make(['errors' => [['message' => 'Smart meter not found.', 'extensions' => ['errorCode' => 'KT-GB-4050']]], 'data' => ['smartMeterTelemetry' => null]]);
                }

                if (! isset($variables['start'])) {
                    return MockResponse::make(['data' => ['smartMeterTelemetry' => array_slice($this->octopusTelemetry, -1)]]);
                }

                $start = CarbonImmutable::parse($variables['start']);
                $end = CarbonImmutable::parse($variables['end']);

                return MockResponse::make(['data' => ['smartMeterTelemetry' => collect($this->octopusTelemetry)
                    ->filter(fn (array $reading) => CarbonImmutable::parse($reading['readAt'])->betweenIncluded($start, $end))
                    ->values()
                    ->all()]]);
            },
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
        ];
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
