<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class ProprietorAddress extends SpatieData
{
    public function __construct(
        #[MapName('line_1')]
        public ?string $line1 = null,
        #[MapName('line_2')]
        public ?string $line2 = null,
        #[MapName('line_3')]
        public ?string $line3 = null,
        #[MapName('line_4')]
        public ?string $line4 = null,
        #[MapName('line_5')]
        public ?string $line5 = null,
        public ?string $postcode = null,
    ) {}
}
