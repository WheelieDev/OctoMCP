<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class BespokePpstariffRates extends SpatieData
{
    public function __construct(
        #[MapName('standing_charge')]
        public ?string $standingCharge = null,
        #[MapName('unit_rate')]
        public ?string $unitRate = null,
        #[MapName('unit_rates')]
        public ?array $unitRates = null,
        #[MapName('payment_method')]
        public ?string $paymentMethod = null,
    ) {}
}
