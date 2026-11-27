<?php

namespace App\Energy;

use App\Models\Meter;
use App\Octopus\OctopusConnector;
use App\Octopus\TariffCode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Costs a meter's real past consumption on the electricity tariffs Octopus
 * offers now in the user's region, to compare with what they actually paid.
 */
class TariffComparison
{
    /** Tariffs only for specific homes (Zero Bills new builds). */
    private const UNAVAILABLE_PREFIXES = ['ZERO-'];

    /** Tariffs that need an EV, battery, solar, heat pump or storage heaters. */
    private const EQUIPMENT_PREFIXES = ['GO-', 'IOG-', 'INTELLI-', 'FLUX-', 'COSY-', 'SNUG-'];

    public function __construct(
        private readonly CostCalculator $costs,
        private readonly Consumption $consumption,
        private readonly Prices $prices,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function compare(EnergyAccount $account, Meter $meter, Period $period): array
    {
        $actual = $this->costs->forMeter($account, $meter, $period);
        $readings = $this->consumption->readings($account->octopus(), $meter, $period);

        if ($readings->isEmpty()) {
            throw new EnergyException('Octopus has no half-hourly readings for this meter in that period, so there is nothing to compare. This needs a smart meter.');
        }

        $current = $account->currentAgreement($meter)->tariff;
        $nightWindow = $account->nightWindow($meter);
        $alternatives = [];

        foreach ($this->tariffsInRegion($current->region) as $product) {
            try {
                $tariff = TariffCode::parse($product['tariff_code']);
                $price = $this->costs->priceOnTariff(
                    $readings,
                    $period,
                    $this->ratesFor(fn (Period $over) => $this->prices->unitPrices($tariff, $over, $nightWindow), $period),
                    $this->ratesFor(fn (Period $over) => $this->prices->standingCharges($tariff, $over), $period),
                );
            } catch (Throwable) {
                continue;
            }

            $total = CostCalculator::pounds($price['energy_pence'] + $price['standing_pence']);

            $alternatives[] = [
                'product_code' => $product['product_code'],
                'name' => $product['name'].($tariff->isMultiRate() ? ' (Economy 7)' : ''),
                'tariff_code' => $product['tariff_code'],
                'rates' => $tariff->isMultiRate() ? 'day and night' : 'single',
                'is_current' => $product['tariff_code'] === $current->code,
                'is_variable' => $product['is_variable'],
                'total_pounds' => $total,
                'difference_pounds' => round($total - $actual['total_pounds'], 2),
                'estimated_from_current_prices' => $price['estimated'],
                'needs_specific_equipment' => $product['needs_specific_equipment'],
            ];
        }

        usort($alternatives, fn (array $a, array $b) => $a['total_pounds'] <=> $b['total_pounds']);

        return [
            'meter_id' => $meter->id,
            ...$period->toArray(),
            'kwh' => $actual['kwh'],
            'actual' => [
                'total_pounds' => $actual['total_pounds'],
                'tariffs' => $actual['tariffs'],
            ],
            'alternatives' => $alternatives,
            'notes' => [
                'Each alternative prices your real half-hourly usage at that tariff\'s published rates. "difference_pounds" is against what you actually paid: negative means it would have been cheaper.',
                'Where a tariff did not exist for the whole period (such as a newly launched fixed tariff), its current prices were applied and "estimated_from_current_prices" is true.',
                'Economy 7 versions use night hours of '.$nightWindow->start().' to '.$nightWindow->end().' GMT'.match ($nightWindow->source) {
                    NightWindow::SOURCE_OCTOPUS => ' (the hours Octopus bills this meter\'s night rate)',
                    default => ' (assumed: Octopus\'s rates for this meter did not show them)',
                }.'; they need a meter set up for Economy 7, which smart meters can be.',
                'Tariffs marked "needs_specific_equipment" (Go, Intelligent Octopus, Flux, Cosy, Snug) need an EV, battery, solar, heat pump or storage heaters. Smart-charging slots outside their fixed cheap window are not included.',
                'Exit fees, discounts and future price changes are not included.',
            ],
        ];
    }

    /**
     * Octopus's current electricity import tariffs for the region, with the
     * Economy 7 version of each product that has one.
     *
     * @return list<array{product_code: string, name: string, tariff_code: string, is_variable: bool, needs_specific_equipment: bool}>
     */
    public function tariffsInRegion(string $region): array
    {
        return Cache::remember("octopus:tariffs-in-region:v2:{$region}", 43200, function () use ($region) {
            $octopus = new OctopusConnector;
            $tariffs = [];

            foreach ($octopus->products()->products()->json('results', []) as $product) {
                $code = $product['code'];

                if ($product['direction'] !== 'IMPORT' || $product['is_prepay'] || $product['is_business']
                    || ($product['brand'] ?? null) !== 'OCTOPUS_ENERGY' || str_starts_with($code, self::UNAVAILABLE_PREFIXES[0])) {
                    continue;
                }

                $detail = $octopus->products()->product($code);

                foreach (['single_register_electricity_tariffs', 'dual_register_electricity_tariffs'] as $kind) {
                    $tariffCode = $detail->json("{$kind}._{$region}.direct_debit_monthly.code");

                    if (! is_string($tariffCode)) {
                        continue;
                    }

                    $tariffs[] = [
                        'product_code' => $code,
                        'name' => $product['display_name'],
                        'tariff_code' => $tariffCode,
                        'is_variable' => (bool) $product['is_variable'],
                        'needs_specific_equipment' => collect(self::EQUIPMENT_PREFIXES)->contains(fn (string $prefix) => str_starts_with($code, $prefix)),
                    ];
                }
            }

            return $tariffs;
        });
    }

    /**
     * The tariff's prices over the period or, for a tariff with none then, its
     * prices around today, which valueAtOrTypical applies by time of day.
     *
     * @template TPrices of UnitPrices
     *
     * @param  callable(Period): TPrices  $fetch
     * @return TPrices
     */
    private function ratesFor(callable $fetch, Period $period): UnitPrices
    {
        $rates = $fetch($period);

        if (! self::isEmpty($rates)) {
            return $rates;
        }

        $today = CarbonImmutable::today(Period::TIMEZONE);

        return $fetch(Period::between($today->subDay(), $today->addDays(2)));
    }

    private static function isEmpty(UnitPrices $prices): bool
    {
        return $prices instanceof TwoRatePrices
            ? $prices->day->isEmpty() || $prices->night->isEmpty()
            : $prices instanceof RateSchedule && $prices->isEmpty();
    }
}
