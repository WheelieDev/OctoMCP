<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class BusinessTariffRenewal extends SpatieData
{
    public function __construct(
        public ?array $agreements = null,
    ) {}
}
