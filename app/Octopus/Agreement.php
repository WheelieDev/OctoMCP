<?php

namespace App\Octopus;

use Carbon\CarbonImmutable;

/**
 * A period a meter point was on one tariff; validTo is null for the current one.
 */
final readonly class Agreement
{
    public function __construct(
        public TariffCode $tariff,
        public CarbonImmutable $validFrom,
        public ?CarbonImmutable $validTo,
    ) {}

    public function covers(CarbonImmutable $moment): bool
    {
        return $moment->gte($this->validFrom) && ($this->validTo === null || $moment->lt($this->validTo));
    }

    /**
     * @return array{tariff_code: string, valid_from: string, valid_to: ?string}
     */
    public function toArray(): array
    {
        return [
            'tariff_code' => $this->tariff->code,
            'valid_from' => $this->validFrom->toIso8601String(),
            'valid_to' => $this->validTo?->toIso8601String(),
        ];
    }

    /**
     * @param  array{tariff_code: string, valid_from: string, valid_to: ?string}  $agreement
     */
    public static function fromArray(array $agreement): self
    {
        return new self(
            TariffCode::parse($agreement['tariff_code']),
            CarbonImmutable::parse($agreement['valid_from']),
            $agreement['valid_to'] === null ? null : CarbonImmutable::parse($agreement['valid_to']),
        );
    }
}
