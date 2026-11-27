<?php

namespace App\Octopus;

use App\Enums\Fuel;

final readonly class OctopusMeter
{
    public function __construct(
        public Fuel $fuel,
        public string $pointNumber,
        public string $serialNumber,
        public bool $isExport,
    ) {}

    /**
     * Identifies the meter when the user picks which meters to keep.
     */
    public function key(): string
    {
        return "{$this->fuel->value}:{$this->pointNumber}:{$this->serialNumber}";
    }

    /**
     * @return array{key: string, fuel: string, point_number: string, serial_number: string, is_export: bool}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key(),
            'fuel' => $this->fuel->value,
            'point_number' => $this->pointNumber,
            'serial_number' => $this->serialNumber,
            'is_export' => $this->isExport,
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
