<?php

namespace App\Energy;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Octopus\Agreement;
use Illuminate\Support\Collection;

/**
 * Works out what a meter's consumption cost (or, for an export meter, earned)
 * by pricing every half-hour at the unit rate in force then, under whichever
 * tariff the meter was on, plus the standing charge for each day.
 */
class CostCalculator
{
    /**
     * kWh per m³ of gas: the standard volume correction (1.02264) times a
     * typical calorific value (39.5 MJ/m³), divided by 3.6 MJ per kWh.
     */
    public const GAS_KWH_PER_CUBIC_METRE = 11.22;

    public function __construct(
        private readonly Prices $prices,
        private readonly Consumption $consumption,
    ) {}

    /**
     * @param  string  $gasUnit  "m3" or "kwh": what the gas meter reports in
     * @param  ?NightWindow  $nightWindow  overrides the meter's Economy 7 night hours
     * @return array<string, mixed>
     */
    public function forMeter(EnergyAccount $account, Meter $meter, Period $period, string $gasUnit = 'm3', ?NightWindow $nightWindow = null): array
    {
        $readings = $this->consumption->readings($account->octopus(), $meter, $period);
        $kwhPerUnit = $this->kwhPerUnit($meter, $gasUnit);
        $isExport = $meter->is_export;
        $nightWindow ??= $meter->nightWindow();
        $twoRate = null;

        $days = collect($period->days())->mapWithKeys(fn ($day) => [$day->toDateString() => ['kwh' => 0.0, 'energy' => 0.0, 'standing' => 0.0]])->all();
        $tariffs = [];
        $unpriced = 0;

        foreach ($account->agreements($meter) as $agreement) {
            $overlap = $this->overlap($agreement, $period);

            if ($overlap === null) {
                continue;
            }

            $rates = $this->prices->unitPrices($agreement->tariff, $overlap, $nightWindow);

            if ($rates instanceof TwoRatePrices) {
                $twoRate ??= ['day_kwh' => 0.0, 'night_kwh' => 0.0];
            }

            $tariffs[] = [
                'tariff_code' => $agreement->tariff->code,
                'product_code' => $agreement->tariff->productCode,
                ...$overlap->toArray(),
            ];

            foreach ($readings->filter(fn (Reading $reading) => $agreement->covers($reading->start)) as $reading) {
                $day = $reading->start->setTimezone(Period::TIMEZONE)->toDateString();
                $kwh = $reading->value * $kwhPerUnit;
                $rate = $rates->valueAt($reading->start);

                $days[$day]['kwh'] += $kwh;

                if ($rates instanceof TwoRatePrices) {
                    $twoRate[$rates->isNight($reading->start) ? 'night_kwh' : 'day_kwh'] += $kwh;
                }

                if ($rate === null) {
                    $unpriced++;

                    continue;
                }

                $days[$day]['energy'] += $kwh * $rate;
            }

            if (! $isExport) {
                $standing = $this->prices->standingCharges($agreement->tariff, $overlap);

                foreach ($overlap->days() as $day) {
                    if (isset($days[$day->toDateString()]) && $agreement->covers($day->utc())) {
                        $days[$day->toDateString()]['standing'] += $standing->valueAt($day->utc()) ?? 0.0;
                    }
                }
            }
        }

        if ($tariffs === []) {
            throw new EnergyException('Octopus has no tariff for this meter in that period.');
        }

        $summary = $this->summary($meter, $period, $readings, $days, $tariffs, $unpriced, $gasUnit);

        if ($twoRate !== null) {
            $summary['economy_7'] = [
                'night_window' => $nightWindow->toArray(),
                'night_kwh' => round($twoRate['night_kwh'], 3),
                'day_kwh' => round($twoRate['day_kwh'], 3),
            ];

            if ($nightWindow->isDefault) {
                $summary['notes'][] = 'Night hours were assumed to be '.NightWindow::DEFAULT_START.' to '.NightWindow::DEFAULT_END.' GMT, the most common Economy 7 window. Octopus does not publish them; the user can set theirs in Octo MCP\'s settings, or ask again with night_start and night_end.';
            }
        }

        return $summary;
    }

    /**
     * Prices consumption on one tariff, using its typical daily prices for any
     * time before it published prices (see RateSchedule::valueAtOrTypical).
     *
     * @param  Collection<int, Reading>  $readings  in kWh
     * @return array{energy_pence: float, standing_pence: float, unpriced: int, estimated: bool}
     */
    public function priceOnTariff(Collection $readings, Period $period, UnitPrices $rates, RateSchedule $standingCharges): array
    {
        $estimated = false;
        $energy = 0.0;
        $unpriced = 0;

        foreach ($readings as $reading) {
            $rate = $rates->valueAtOrTypical($reading->start, $estimated);

            if ($rate === null) {
                $unpriced++;

                continue;
            }

            $energy += $reading->value * $rate;
        }

        $standing = 0.0;
        foreach ($period->days() as $day) {
            $standing += $standingCharges->valueAtOrTypical($day->utc(), $estimated) ?? 0.0;
        }

        return ['energy_pence' => $energy, 'standing_pence' => $standing, 'unpriced' => $unpriced, 'estimated' => $estimated];
    }

    public function kwhPerUnit(Meter $meter, string $gasUnit): float
    {
        return $meter->fuel === Fuel::Gas && $gasUnit === 'm3' ? self::GAS_KWH_PER_CUBIC_METRE : 1.0;
    }

    public static function pounds(float $pence): float
    {
        return round($pence / 100, 2);
    }

    private function overlap(Agreement $agreement, Period $period): ?Period
    {
        $from = $agreement->validFrom->max($period->from);
        $to = $agreement->validTo === null ? $period->to : $agreement->validTo->min($period->to);

        return $from->lt($to) ? Period::between($from, $to) : null;
    }

    /**
     * @param  Collection<int, Reading>  $readings
     * @param  array<string, array{kwh: float, energy: float, standing: float}>  $days
     * @param  list<array<string, string>>  $tariffs
     * @return array<string, mixed>
     */
    private function summary(Meter $meter, Period $period, Collection $readings, array $days, array $tariffs, int $unpriced, string $gasUnit): array
    {
        $energy = array_sum(array_column($days, 'energy'));
        $standing = array_sum(array_column($days, 'standing'));
        $kwh = array_sum(array_column($days, 'kwh'));

        $notes = [];

        if ($readings->isEmpty()) {
            $notes[] = 'Octopus has no readings for this meter in that period. It only has them for smart meters, usually up to the end of yesterday.';
        }

        $daysWithReadings = $readings->map(fn (Reading $reading) => $reading->start->setTimezone(Period::TIMEZONE)->toDateString())->unique();
        $daysWithout = array_values(array_diff(array_keys($days), $daysWithReadings->all()));

        if ($readings->isNotEmpty() && $daysWithout !== []) {
            $notes[] = 'Octopus has no readings yet for '.implode(', ', $daysWithout).', so only the standing charge is counted for '.(count($daysWithout) === 1 ? 'that day' : 'those days').'. Readings usually arrive a day or two later.';
        }

        if ($unpriced > 0) {
            $notes[] = "{$unpriced} half-hours had no published price and were left out.";
        }

        if ($meter->fuel === Fuel::Gas) {
            $notes[] = $gasUnit === 'm3'
                ? 'Gas readings were treated as m³ (as SMETS2 meters report) and converted at '.self::GAS_KWH_PER_CUBIC_METRE.' kWh per m³. If this meter reports kWh (SMETS1), ask again with gas_unit "kwh".'
                : 'Gas readings were treated as kWh (as SMETS1 meters report).';
        }

        return [
            'meter_id' => $meter->id,
            'kind' => $meter->is_export ? 'earnings' : 'cost',
            ...$period->toArray(),
            'total_pounds' => self::pounds($meter->is_export ? $energy : $energy + $standing),
            'energy_pounds' => self::pounds($energy),
            'standing_charges_pounds' => self::pounds($standing),
            'kwh' => round($kwh, 3),
            'average_pence_per_kwh' => $kwh > 0 ? round($energy / $kwh, 2) : null,
            'tariffs' => $tariffs,
            'days' => collect($days)->map(fn (array $day, string $date) => [
                'date' => $date,
                'kwh' => round($day['kwh'], 3),
                'energy_pounds' => self::pounds($day['energy']),
                'standing_charge_pounds' => self::pounds($day['standing']),
                'total_pounds' => self::pounds($meter->is_export ? $day['energy'] : $day['energy'] + $day['standing']),
            ])->values()->all(),
            'notes' => $notes,
        ];
    }
}
