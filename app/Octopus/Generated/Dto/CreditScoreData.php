<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class CreditScoreData extends SpatieData
{
    public function __construct(
        public ?int $score = null,
        #[MapName('risk_bracket')]
        public ?string $riskBracket = null,
    ) {}
}
