<?php

namespace App\Energy;

use Carbon\CarbonImmutable;

/**
 * A tariff's unit price at any moment, in pence per kWh including VAT.
 */
interface UnitPrices
{
    /**
     * The price in force at the moment, or null when none was published for it.
     */
    public function valueAt(CarbonImmutable $moment): ?float;

    /**
     * Like valueAt, but before the tariff published prices it uses its price at
     * the same time of day once it had, so recently launched tariffs can still
     * be costed for past usage.
     *
     * @param  bool  $estimated  set to true when that fallback was used
     */
    public function valueAtOrTypical(CarbonImmutable $moment, bool &$estimated = false): ?float;
}
