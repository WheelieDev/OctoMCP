<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class Address extends SpatieData
{
    public function __construct(
        #[MapName('address_line_1')]
        public ?string $addressLine1 = null,
        #[MapName('address_line_2')]
        public ?string $addressLine2 = null,
        #[MapName('address_line_3')]
        public ?string $addressLine3 = null,
        public ?string $town = null,
        public ?string $county = null,
        public ?string $postcode = null,
        #[MapName('delivery_point_identifier')]
        public ?string $deliveryPointIdentifier = null,
    ) {}
}
