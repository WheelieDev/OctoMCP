<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class Metadata extends SpatieData
{
    public function __construct(
        public ?string $key = null,
        public mixed $value = null,
    ) {}
}
