<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class AgreementsCreated extends SpatieData
{
    public function __construct(
        #[MapName('account_number')]
        public ?string $accountNumber = null,
        public ?array $agreements = null,
    ) {}
}
