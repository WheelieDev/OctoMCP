<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Commission extends SpatieData
{
    public function __construct(
        #[MapName('unit_rate_uplift')]
        public ?string $unitRateUplift = null,
        #[MapName('standing_charge_uplift')]
        public ?string $standingChargeUplift = null,
        #[MapName('fixed_tpi_fee')]
        public ?int $fixedTpiFee = null,
        #[MapName('affiliate_organisation_name')]
        public ?string $affiliateOrganisationName = null,
        #[MapName('affiliate_link_subdomain')]
        public ?string $affiliateLinkSubdomain = null,
    ) {}
}
