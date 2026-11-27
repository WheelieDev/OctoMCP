<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Data as SpatieData;

class PaginatedHistoricalChargeList extends SpatieData
{
    public function __construct(
        public ?int $count = null,
        public ?string $next = null,
        public ?string $previous = null,
        public ?array $results = null,
    ) {}
}
