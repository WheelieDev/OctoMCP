<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Product extends SpatieData
{
    public function __construct(
        public ?string $code = null,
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
        #[MapName('tariffs_active_at')]
        public ?string $tariffsActiveAt = null,
        #[MapName('single_register_electricity_tariffs')]
        public ?object $singleRegisterElectricityTariffs = null,
        #[MapName('dual_register_electricity_tariffs')]
        public ?object $dualRegisterElectricityTariffs = null,
        #[MapName('four_rate_ev_electricity_tariffs')]
        public ?object $fourRateEvElectricityTariffs = null,
        #[MapName('single_register_gas_tariffs')]
        public ?object $singleRegisterGasTariffs = null,
        #[MapName('sample_quotes')]
        public mixed $sampleQuotes = null,
        #[MapName('sample_consumption')]
        public mixed $sampleConsumption = null,
        public ?array $links = null,
        public ?string $brand = null,
    ) {}
}
