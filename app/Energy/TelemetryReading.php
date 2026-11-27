<?php

namespace App\Energy;

use Carbon\CarbonImmutable;

/**
 * One reading an Octopus Home Mini sent for a smart meter. For a grouped
 * range, the reading is the latest in its interval and the deltas cover the
 * interval. Octopus leaves out any figure the meter did not report.
 */
final readonly class TelemetryReading
{
    public function __construct(
        public CarbonImmutable $readAt,
        /** The meter's import register, in kWh. */
        public ?float $meterReadingKwh,
        /** The meter's export register, in kWh. */
        public ?float $exportReadingKwh,
        /** Power drawn at the time, in watts (negative while exporting). */
        public ?float $demandWatts,
        /** Energy used from this reading to the next, in kWh. */
        public ?float $consumptionKwh,
        /** What that energy cost, in pence including VAT. */
        public ?float $costPence,
    ) {}

    /**
     * @param  array<string, mixed>  $telemetry  a SmartMeterTelemetryType, in Wh, W and pence
     */
    public static function fromOctopus(array $telemetry): self
    {
        $number = fn (string $field, float $divisor = 1) => isset($telemetry[$field]) && is_numeric($telemetry[$field])
            ? (float) $telemetry[$field] / $divisor
            : null;

        return new self(
            CarbonImmutable::parse($telemetry['readAt']),
            $number('consumption', 1000),
            $number('export', 1000),
            $number('demand'),
            $number('consumptionDelta', 1000),
            $number('costDeltaWithTax'),
        );
    }
}
