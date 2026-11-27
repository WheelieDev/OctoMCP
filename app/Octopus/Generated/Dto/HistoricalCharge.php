<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class HistoricalCharge extends SpatieData
{
    public function __construct(
        #[MapName('value_exc_vat')]
        public int|float|null $valueExcVat = null,
        #[MapName('value_inc_vat')]
        public int|float|null $valueIncVat = null,
        #[MapName('valid_from')]
        public ?string $validFrom = null,
        #[MapName('valid_to')]
        public ?string $validTo = null,
        #[MapName('payment_method')]
        public ?string $paymentMethod = null,
    ) {}
}
