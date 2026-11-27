<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class Link extends SpatieData
{
    public function __construct(
        public ?string $href = null,
        public ?string $method = null,
        public ?string $rel = null,
    ) {}
}
