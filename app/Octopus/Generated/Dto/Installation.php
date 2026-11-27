<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Installation extends SpatieData
{
    public function __construct(
        #[MapName('fit_id')]
        public ?string $fitId = null,
        #[MapName('rego_id')]
        public ?string $regoId = null,
        #[MapName('technology_type')]
        public ?string $technologyType = null,
        #[MapName('capacity_in_kw')]
        public ?string $capacityInKw = null,
        #[MapName('estimated_annual_generation_in_kwh')]
        public ?string $estimatedAnnualGenerationInKwh = null,
    ) {}
}
