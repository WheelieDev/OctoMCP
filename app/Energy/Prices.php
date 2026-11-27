<?php

namespace App\Energy;

use App\Enums\Fuel;
use App\Octopus\OctopusConnector;
use App\Octopus\TariffCode;
use Illuminate\Support\Facades\Cache;
use Saloon\Http\Response;

/**
 * A tariff's published unit rates and standing charges. Prices are public, so
 * they are fetched without the user's key and cached for everyone.
 */
class Prices
{
    private const PAGE_SIZE = 1500;

    private const CACHE_SECONDS = 1800;

    /**
     * A one-rate tariff's unit rates in pence per kWh, including VAT. Use
     * unitPrices for a tariff that may have day and night rates.
     *
     * @throws EnergyException for tariffs with more than one rate, such as Economy 7
     */
    public function unitRates(TariffCode $tariff, Period $period): RateSchedule
    {
        if ($tariff->isMultiRate()) {
            throw new EnergyException("{$tariff->code} has separate day and night rates (such as Economy 7), which Octo MCP cannot price yet.");
        }

        return $this->schedule('unit-rates', $tariff, $period, fn (OctopusConnector $octopus, int $page) => $tariff->fuel === Fuel::Electricity
            ? $octopus->products()->electricityTariffStandardUnitRates($tariff->productCode, $tariff->code, $page, self::PAGE_SIZE, $period->fromUtc(), $period->toUtc())
            : $octopus->products()->gasTariffStandardUnitRates($tariff->productCode, $tariff->code, $page, self::PAGE_SIZE, $period->fromUtc(), $period->toUtc()));
    }

    /**
     * The tariff's unit prices: its published rates for a one-rate tariff, or
     * its day and night rates split by the night hours for a two-rate one.
     */
    public function unitPrices(TariffCode $tariff, Period $period, ?NightWindow $window = null): UnitPrices
    {
        if (! $tariff->isMultiRate()) {
            return $this->unitRates($tariff, $period);
        }

        if ($tariff->fuel !== Fuel::Electricity || $tariff->rates !== 2) {
            throw new EnergyException("{$tariff->code} has {$tariff->rates} rates, which Octo MCP cannot price yet.");
        }

        return new TwoRatePrices(
            $this->schedule('day-rates', $tariff, $period, fn (OctopusConnector $octopus, int $page) => $octopus->products()->electricityTariffDayUnitRates($tariff->productCode, $tariff->code, $page, self::PAGE_SIZE, $period->fromUtc(), $period->toUtc())),
            $this->schedule('night-rates', $tariff, $period, fn (OctopusConnector $octopus, int $page) => $octopus->products()->electricityTariffNightUnitRates($tariff->productCode, $tariff->code, $page, self::PAGE_SIZE, $period->fromUtc(), $period->toUtc())),
            $window ?? NightWindow::default(),
        );
    }

    /**
     * Standing charges in pence per day, including VAT.
     */
    public function standingCharges(TariffCode $tariff, Period $period): RateSchedule
    {
        return $this->schedule('standing-charges', $tariff, $period, fn (OctopusConnector $octopus, int $page) => $tariff->fuel === Fuel::Electricity
            ? $octopus->products()->electricityTariffStandingCharges($tariff->productCode, $tariff->code, $page, self::PAGE_SIZE, $period->fromUtc(), $period->toUtc())
            : $octopus->products()->gasTariffStandingCharges($tariff->productCode, $tariff->code, $page, self::PAGE_SIZE, $period->fromUtc(), $period->toUtc()));
    }

    /**
     * @param  callable(OctopusConnector, int): Response  $fetchPage
     */
    private function schedule(string $kind, TariffCode $tariff, Period $period, callable $fetchPage): RateSchedule
    {
        $key = "octopus:{$kind}:{$tariff->code}:{$period->fromUtc()}:{$period->toUtc()}";

        $results = Cache::remember($key, self::CACHE_SECONDS, function () use ($fetchPage) {
            $octopus = new OctopusConnector;
            $results = [];
            $page = 1;

            do {
                $response = $fetchPage($octopus, $page++);
                array_push($results, ...$response->json('results', []));
            } while ($response->json('next') !== null && $page <= 50);

            return $results;
        });

        return RateSchedule::fromOctopus($results);
    }
}
