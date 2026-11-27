<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class EmailQuote extends SpatieData
{
    public function __construct(
        public ?array $emails = null,
        #[MapName('smart_product')]
        public ?string $smartProduct = null,
        #[MapName('referral_code')]
        public ?string $referralCode = null,
    ) {}
}
