<?php

namespace App\Octopus;

use App\Enums\Fuel;
use Carbon\CarbonImmutable;

final readonly class OctopusMeter
{
    /**
     * @param  ?bool  $hasReadings  whether Octopus has any readings for the meter, or null when that is not known
     * @param  bool  $isTwoRate  whether its current tariff has day and night rates (Economy 7)
     */
    public function __construct(
        public Fuel $fuel,
        public string $pointNumber,
        public string $serialNumber,
        public bool $isExport,
        public ?bool $hasReadings = null,
        public ?CarbonImmutable $latestReadingAt = null,
        public bool $isTwoRate = false,
    ) {}

    public function withReadings(?bool $hasReadings, ?CarbonImmutable $latestReadingAt): self
    {
        return new self($this->fuel, $this->pointNumber, $this->serialNumber, $this->isExport, $hasReadings, $latestReadingAt, $this->isTwoRate);
    }

    public function withTwoRate(bool $isTwoRate): self
    {
        return new self($this->fuel, $this->pointNumber, $this->serialNumber, $this->isExport, $this->hasReadings, $this->latestReadingAt, $isTwoRate);
    }

    /**
     * Identifies the meter when the user picks which meters to keep.
     */
    public function key(): string
    {
        return self::keyFor($this->fuel, $this->pointNumber, $this->serialNumber);
    }

    /**
     * The key for a meter, wherever its details come from.
     */
    public static function keyFor(Fuel $fuel, string $pointNumber, string $serialNumber): string
    {
        return "{$fuel->value}:{$pointNumber}:{$serialNumber}";
    }

    /**
     * @return array{key: string, fuel: string, point_number: string, serial_number: string, is_export: bool, latest_reading_at: ?string, is_two_rate: bool}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key(),
            'fuel' => $this->fuel->value,
            'point_number' => $this->pointNumber,
            'serial_number' => $this->serialNumber,
            'is_export' => $this->isExport,
            'latest_reading_at' => $this->latestReadingAt?->toIso8601String(),
            'is_two_rate' => $this->isTwoRate,
        ];
    }

    /**
     * @return array{fuel: Fuel, point_number: string, serial_number: string, is_export: bool}
     */
    public function attributes(): array
    {
        return [
            'fuel' => $this->fuel,
            'point_number' => $this->pointNumber,
            'serial_number' => $this->serialNumber,
            'is_export' => $this->isExport,
        ];
    }
}
