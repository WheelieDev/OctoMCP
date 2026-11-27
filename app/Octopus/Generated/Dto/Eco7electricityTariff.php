<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Eco7electricityTariff extends SpatieData
{
    public function __construct(
        public ?string $code = null,
        #[MapName('standing_charge_exc_vat')]
        public int|float|null $standingChargeExcVat = null,
        #[MapName('standing_charge_inc_vat')]
        public int|float|null $standingChargeIncVat = null,
        #[MapName('online_discount_exc_vat')]
        public ?int $onlineDiscountExcVat = null,
        #[MapName('online_discount_inc_vat')]
        public int|float|null $onlineDiscountIncVat = null,
        #[MapName('dual_fuel_discount_exc_vat')]
        public ?int $dualFuelDiscountExcVat = null,
        #[MapName('dual_fuel_discount_inc_vat')]
        public int|float|null $dualFuelDiscountIncVat = null,
        #[MapName('exit_fees_exc_vat')]
        public ?int $exitFeesExcVat = null,
        #[MapName('exit_fees_inc_vat')]
        public ?int $exitFeesIncVat = null,
        #[MapName('exit_fees_type')]
        public ?string $exitFeesType = null,
        public ?array $links = null,
        #[MapName('day_unit_rate_exc_vat')]
        public int|float|null $dayUnitRateExcVat = null,
        #[MapName('day_unit_rate_inc_vat')]
        public int|float|null $dayUnitRateIncVat = null,
        #[MapName('night_unit_rate_exc_vat')]
        public int|float|null $nightUnitRateExcVat = null,
        #[MapName('night_unit_rate_inc_vat')]
        public int|float|null $nightUnitRateIncVat = null,
    ) {}
}
