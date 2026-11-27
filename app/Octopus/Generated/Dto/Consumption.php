<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Consumption extends SpatieData
{
    public function __construct(
        public ?string $consumption = null,
        #[MapName('interval_start')]
        public ?string $intervalStart = null,
        #[MapName('interval_end')]
        public ?string $intervalEnd = null,
    ) {}
}
