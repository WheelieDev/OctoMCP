<?php

namespace App\Energy;

use Carbon\CarbonImmutable;

/**
 * One consumption figure from a meter, in the meter's own unit (kWh, or m³
 * for SMETS2 gas meters).
 */
final readonly class Reading
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public float $value,
    ) {}
}
