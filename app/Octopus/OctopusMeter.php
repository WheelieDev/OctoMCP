<?php

namespace App\Octopus;

use App\Enums\Fuel;
use Carbon\CarbonImmutable;

final readonly class OctopusMeter
{
    /**
     * @param  ?bool  $hasReadings  whether Octopus has any readings for the meter, or null when that is not known
     */
    public function __construct(
        public Fuel $fuel,
        public string $pointNumber,
        public string $serialNumber,
        public bool $isExport,
        public ?bool $hasReadings = null,
        public ?CarbonImmutable $latestReadingAt = null,
    ) {}

    public function withReadings(?bool $hasReadings, ?CarbonImmutable $latestReadingAt): self
    {
        return new self($this->fuel, $this->pointNumber, $this->serialNumber, $this->isExport, $hasReadings, $latestReadingAt);
    }

    /**
     * Identifies the meter when the user picks which meters to keep.
     */
    public function key(): string
    {
        return "{$this->fuel->value}:{$this->pointNumber}:{$this->serialNumber}";
    }

    /**
     * @return array{key: string, fuel: string, point_number: string, serial_number: string, is_export: bool, latest_reading_at: ?string}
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
