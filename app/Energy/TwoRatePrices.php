<?php

namespace App\Energy;

use Carbon\CarbonImmutable;

/**
 * Economy 7 and other two-rate tariffs: the night rate inside the meter's
 * night hours, the day rate the rest of the time.
 */
final readonly class TwoRatePrices implements UnitPrices
{
    public function __construct(
        public RateSchedule $day,
        public RateSchedule $night,
        public NightWindow $window,
    ) {}

    public function valueAt(CarbonImmutable $moment): ?float
    {
        return $this->ratesAt($moment)->valueAt($moment);
    }

    public function valueAtOrTypical(CarbonImmutable $moment, bool &$estimated = false): ?float
    {
        return $this->ratesAt($moment)->valueAtOrTypical($moment, $estimated);
    }

    public function isNight(CarbonImmutable $moment): bool
    {
        return $this->window->contains($moment);
    }

    private function ratesAt(CarbonImmutable $moment): RateSchedule
    {
        return $this->window->contains($moment) ? $this->night : $this->day;
    }
}
