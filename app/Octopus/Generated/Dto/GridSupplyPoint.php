<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class GridSupplyPoint extends SpatieData
{
    public function __construct(
        #[MapName('group_id')]
        public ?string $groupId = null,
    ) {}
}
