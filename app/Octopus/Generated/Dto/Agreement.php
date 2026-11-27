<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Agreement extends SpatieData
{
    public function __construct(
        public ?string $mpxn = null,
        #[MapName('tariff_code')]
        public ?string $tariffCode = null,
        #[MapName('valid_from_date')]
        public ?string $validFromDate = null,
        #[MapName('valid_to_date')]
        public ?string $validToDate = null,
        #[MapName('bespoke_tariff_rates')]
        public ?array $bespokeTariffRates = null,
        public mixed $commission = null,
    ) {}
}
