<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Proprietor extends SpatieData
{
    public function __construct(
        #[MapName('first_name')]
        public ?string $firstName = null,
        #[MapName('last_name')]
        public ?string $lastName = null,
        #[MapName('email_address')]
        public ?string $emailAddress = null,
        #[MapName('phone_number')]
        public ?string $phoneNumber = null,
        public mixed $address = null,
        #[MapName('date_of_birth')]
        public ?string $dateOfBirth = null,
    ) {}
}
