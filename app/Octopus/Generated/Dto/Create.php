<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

/**
 * Serializer to create an account via a REST API.
 *
 * Temporary to allow for legacy behaviour where
 * uplifts do not count towards quoted amounts,
 * which is potentially only OEGB behaviour.
 */
class Create extends SpatieData
{
    public function __construct(
        #[MapName('brand_code')]
        public ?string $brandCode = null,
        public ?string $reference = null,
        #[MapName('sold_at')]
        public ?string $soldAt = null,
        #[MapName('preferred_ssd')]
        public ?string $preferredSsd = null,
        #[MapName('account_type')]
        public ?string $accountType = null,
        public ?string $source = null,
        #[MapName('sales_channel')]
        public ?string $salesChannel = null,
        #[MapName('sales_subchannel')]
        public ?string $salesSubchannel = null,
        #[MapName('billing_address')]
        public ?Address $billingAddress = null,
        public ?array $users = null,
        public ?Affiliate $affiliate = null,
        public ?array $metadata = null,
        #[MapName('referral_code')]
        public ?string $referralCode = null,
        #[MapName('signup_reward_code')]
        public ?string $signupRewardCode = null,
        #[MapName('promo_reward_code')]
        public ?string $promoRewardCode = null,
        #[MapName('account_reference')]
        public ?string $accountReference = null,
        #[MapName('is_change_of_tenancy')]
        public ?bool $isChangeOfTenancy = null,
        #[MapName('requires_postal_comms')]
        public ?bool $requiresPostalComms = null,
        #[MapName('smart_meter_read_permission')]
        public ?string $smartMeterReadPermission = null,
        #[MapName('smart_meter_interest')]
        public ?string $smartMeterInterest = null,
        public ?Business $business = null,
        public mixed $payment = null,
        public ?Deposit $deposit = null,
        #[MapName('electricity_meter_points')]
        public ?array $electricityMeterPoints = null,
        #[MapName('gas_meter_points')]
        public ?array $gasMeterPoints = null,
        #[MapName('quote_code')]
        public ?string $quoteCode = null,
        #[MapName('quote_request_code')]
        public ?string $quoteRequestCode = null,
        #[MapName('billing_options')]
        public mixed $billingOptions = null,
        #[MapName('previous_billing_address')]
        public ?Address $previousBillingAddress = null,
        #[MapName('smart_onboarding_product_type')]
        public ?string $smartOnboardingProductType = null,
    ) {}
}
