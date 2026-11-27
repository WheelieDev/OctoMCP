<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class Deposit extends SpatieData
{
    public function __construct(
        public ?int $amount = null,
        public ?string $key = null,
        public ?string $reason = null,
    ) {}
}
