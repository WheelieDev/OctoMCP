<?php

namespace App\Energy;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Octopus\OctopusConnector;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A meter's consumption from Octopus. Octopus only has this for smart meters,
 * and usually up to the end of the previous day.
 */
class Consumption
{
    /** Octopus's largest page: a year of half-hours. */
    private const PAGE_SIZE = 25000;

    public const GROUPINGS = ['hour', 'day', 'week', 'month', 'quarter'];

    /**
     * @param  ?string  $groupBy  one of GROUPINGS, or null for half-hours
     * @return Collection<int, Reading> oldest first
     */
    public function readings(OctopusConnector $octopus, Meter $meter, Period $period, ?string $groupBy = null): Collection
    {
        $readings = [];
        $page = 1;

        do {
            $response = $meter->fuel === Fuel::Electricity
                ? $octopus->electricityMeterPoints()->electricityConsumption($meter->point_number, $meter->serial_number, $groupBy, $page, self::PAGE_SIZE, $period->fromUtc(), $period->toUtc())
                : $octopus->gasMeterPoints()->gasConsumption($meter->point_number, $meter->serial_number, $groupBy, $page, self::PAGE_SIZE, $period->fromUtc(), $period->toUtc());

            foreach ($response->json('results', []) as $result) {
                $readings[] = new Reading(
                    CarbonImmutable::parse($result['interval_start']),
                    CarbonImmutable::parse($result['interval_end']),
                    (float) $result['consumption'],
                );
            }

            $page++;
        } while ($response->json('next') !== null && $page <= 20);

        return collect($readings)->sortBy(fn (Reading $reading) => $reading->start->getTimestamp())->values();
    }
}
