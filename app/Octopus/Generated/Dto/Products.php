<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Products extends SpatieData
{
    public function __construct(
        public ?string $code = null,
        public ?string $direction = null,
        #[MapName('full_name')]
        public ?string $fullName = null,
        #[MapName('display_name')]
        public ?string $displayName = null,
        public ?string $description = null,
        #[MapName('is_variable')]
        public ?bool $isVariable = null,
        #[MapName('is_green')]
        public ?bool $isGreen = null,
        #[MapName('is_tracker')]
        public ?bool $isTracker = null,
        #[MapName('is_prepay')]
        public ?bool $isPrepay = null,
        #[MapName('is_business')]
        public ?bool $isBusiness = null,
        #[MapName('is_restricted')]
        public ?bool $isRestricted = null,
        public ?int $term = null,
        #[MapName('available_from')]
        public ?string $availableFrom = null,
        #[MapName('available_to')]
        public ?string $availableTo = null,
        public ?array $links = null,
        public ?string $brand = null,
    ) {}
}
