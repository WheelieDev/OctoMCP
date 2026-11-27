<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class BespokeRegisterRate extends SpatieData
{
    public function __construct(
        #[MapName('rate_type')]
        public ?string $rateType = null,
        #[MapName('unit_rate')]
        public ?string $unitRate = null,
        #[MapName('payment_method')]
        public ?string $paymentMethod = null,
        #[MapName('register_identifier')]
        public ?string $registerIdentifier = null,
    ) {}
}
