<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Business extends SpatieData
{
    public function __construct(
        public ?string $name = null,
        public ?string $number = null,
        #[MapName('business_type')]
        public ?string $businessType = null,
        #[MapName('is_ccl_exempt')]
        public ?bool $isCclExempt = null,
        #[MapName('is_vat_exempt')]
        public ?bool $isVatExempt = null,
        #[MapName('head_count')]
        public ?int $headCount = null,
        #[MapName('annual_turnover')]
        public ?int $annualTurnover = null,
        #[MapName('credit_reference_id')]
        public ?string $creditReferenceId = null,
        #[MapName('phone_number')]
        public ?string $phoneNumber = null,
        public mixed $proprietor = null,
    ) {}
}
