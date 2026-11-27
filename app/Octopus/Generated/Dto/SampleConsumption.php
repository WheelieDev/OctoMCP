<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class SampleConsumption extends SpatieData
{
    public function __construct(
        #[MapName('electricity_single_rate')]
        public ?object $electricitySingleRate = null,
        #[MapName('electricity_dual_rate')]
        public ?object $electricityDualRate = null,
        #[MapName('dual_fuel_single_rate')]
        public ?object $dualFuelSingleRate = null,
        #[MapName('dual_fuel_dual_rate')]
        public ?object $dualFuelDualRate = null,
    ) {}
}
