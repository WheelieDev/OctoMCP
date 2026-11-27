<?php

namespace App\Octopus;

use App\Enums\Fuel;
use InvalidArgumentException;

/**
 * An Octopus tariff code such as E-1R-AGILE-24-10-01-H: the fuel (E or G), the
 * number of rates (1R, or 2R for Economy 7), the product code and the region
 * letter (the grid supply point, A to P).
 */
final readonly class TariffCode
{
    public function __construct(
        public string $code,
        public Fuel $fuel,
        public int $rates,
        public string $productCode,
        public string $region,
    ) {}

    public static function parse(string $code): self
    {
        if (! preg_match('/^([EG])-(\d)R-(.+)-([A-P])$/', $code, $parts)) {
            throw new InvalidArgumentException("Unrecognised Octopus tariff code [{$code}].");
        }

        return new self(
            code: $code,
            fuel: $parts[1] === 'E' ? Fuel::Electricity : Fuel::Gas,
            rates: (int) $parts[2],
            productCode: $parts[3],
            region: $parts[4],
        );
    }

    /**
     * Economy 7 and other tariffs with a separate price per meter register.
     */
    public function isMultiRate(): bool
    {
        return $this->rates > 1;
    }
}
