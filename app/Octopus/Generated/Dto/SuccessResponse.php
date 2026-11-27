<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class SuccessResponse extends SpatieData
{
    public function __construct(
        public ?string $number = null,
    ) {}
}
