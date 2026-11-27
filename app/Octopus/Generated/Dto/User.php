<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class User extends SpatieData
{
    public function __construct(
        public ?string $title = null,
        #[MapName('given_name')]
        public ?string $givenName = null,
        #[MapName('family_name')]
        public ?string $familyName = null,
        #[MapName('date_of_birth')]
        public ?string $dateOfBirth = null,
        public ?string $label = null,
        public ?string $email = null,
        public ?string $mobile = null,
        public ?string $landline = null,
        #[MapName('opted_in_for_marketing')]
        public ?bool $optedInForMarketing = null,
        #[MapName('opted_in_to_third_parties')]
        public ?bool $optedInToThirdParties = null,
        public mixed $psr = null,
        #[MapName('credit_score_data')]
        public ?CreditScoreData $creditScoreData = null,
    ) {}
}
