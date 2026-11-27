<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class ValidationOrDomainError extends SpatieData
{
    public function __construct(
        public ?array $errors = null,
    ) {}
}
