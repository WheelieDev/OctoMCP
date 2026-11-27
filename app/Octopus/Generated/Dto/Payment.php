<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Payment extends SpatieData
{
    public function __construct(
        public ?string $method = null,
        #[MapName('account_name')]
        public ?string $accountName = null,
        #[MapName('account_number')]
        public ?string $accountNumber = null,
        #[MapName('account_sort_code')]
        public ?string $accountSortCode = null,
        #[MapName('payment_day')]
        public ?int $paymentDay = null,
        #[MapName('delay_days')]
        public ?int $delayDays = null,
    ) {}
}
