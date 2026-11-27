<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class PaginatedGridSupplyPointList extends SpatieData
{
    public function __construct(
        public ?int $count = null,
        public ?string $next = null,
        public ?string $previous = null,
        public ?array $results = null,
    ) {}
}
