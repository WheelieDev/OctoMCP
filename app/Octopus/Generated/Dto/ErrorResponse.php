<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class ErrorResponse extends SpatieData
{
    public function __construct(
        public ?string $detail = null,
    ) {}
}
