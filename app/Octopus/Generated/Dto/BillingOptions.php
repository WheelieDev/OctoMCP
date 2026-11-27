<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class BillingOptions extends SpatieData
{
    public function __construct(
        #[MapName('period_start_day')]
        public ?int $periodStartDay = null,
        #[MapName('period_start_month')]
        public ?int $periodStartMonth = null,
        #[MapName('period_length')]
        public ?int $periodLength = null,
    ) {}
}
