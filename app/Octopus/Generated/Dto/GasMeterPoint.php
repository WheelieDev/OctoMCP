<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class GasMeterPoint extends SpatieData
{
    public function __construct(
        #[MapName('tariff_code')]
        public ?string $tariffCode = null,
        #[MapName('quoted_product_id')]
        public ?int $quotedProductId = null,
        public ?Address $address = null,
        #[MapName('current_supplier_name')]
        public ?string $currentSupplierName = null,
        #[MapName('current_supplier_tariff')]
        public ?string $currentSupplierTariff = null,
        #[MapName('has_smart_meter')]
        public ?bool $hasSmartMeter = null,
        #[MapName('consumption_standard')]
        public ?int $consumptionStandard = null,
        #[MapName('unit_rate_uplift')]
        public ?string $unitRateUplift = null,
        #[MapName('standing_charge_uplift')]
        public ?string $standingChargeUplift = null,
        #[MapName('fixed_tpi_fee')]
        public ?int $fixedTpiFee = null,
        public ?Quote $quote = null,
        #[MapName('bespoke_tariff_rates')]
        public mixed $bespokeTariffRates = null,
        #[MapName('bespoke_pps_tariff_rates')]
        public ?array $bespokePpsTariffRates = null,
        #[MapName('meter_type')]
        public ?string $meterType = null,
        #[MapName('preferred_ssd')]
        public ?string $preferredSsd = null,
        public ?string $mprn = null,
    ) {}
}
