<?php

namespace App\Octopus\Generated\Dto;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data as SpatieData;

class ExportDetails extends SpatieData
{
    public function __construct(
        #[MapName('import_mpan')]
        public ?string $importMpan = null,
        #[MapName('site_contact_name')]
        public ?string $siteContactName = null,
        #[MapName('site_contact_phone')]
        public ?string $siteContactPhone = null,
        #[MapName('site_contact_email')]
        public ?string $siteContactEmail = null,
        public ?array $installations = null,
    ) {}
}
