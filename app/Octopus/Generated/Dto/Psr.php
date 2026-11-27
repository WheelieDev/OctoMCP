<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Psr extends SpatieData
{
    public function __construct(
        #[MapName('requires_signup')]
        public ?bool $requiresSignup = null,
    ) {}
}
