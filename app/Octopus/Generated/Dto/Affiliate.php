<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

/**
 * This serializer is used to allow affiliates to pass a signup reward code when creating
 * accounts
 * which later will then give credit to the accounts once their payments start.
 */
class Affiliate extends SpatieData
{
    public function __construct(
        #[MapName('signup_reward_code')]
        public ?string $signupRewardCode = null,
        #[MapName('organization_name')]
        public ?string $organizationName = null,
        #[MapName('affiliate_link_subdomain')]
        public ?string $affiliateLinkSubdomain = null,
    ) {}
}
