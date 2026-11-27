<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class BespokeTariffRate extends SpatieData
{
    public function __construct(
        #[MapName('standing_charge')]
        public ?string $standingCharge = null,
        #[MapName('unit_rate')]
        public ?string $unitRate = null,
        #[MapName('meter_serial_number')]
        public ?string $meterSerialNumber = null,
        public ?array $registers = null,
    ) {}
}
