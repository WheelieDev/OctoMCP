<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Quote extends SpatieData
{
    public function __construct(
        #[MapName('annual_payment')]
        public ?int $annualPayment = null,
    ) {}
}
