<?php

namespace App\Octopus\GraphQL;

use Carbon\CarbonImmutable;

/**
 * Live readings that an Octopus Home Mini sends for a smart meter device:
 * the latest one alone, or every reading in a range at a grouping.
 */
class SmartMeterTelemetry extends GraphQLRequest
{
    /**
     * @param  ?string  $grouping  a TelemetryGrouping, required with a range
     */
    public function __construct(
        protected readonly string $deviceId,
        protected readonly ?CarbonImmutable $start = null,
        protected readonly ?CarbonImmutable $end = null,
        protected readonly ?string $grouping = null,
    ) {}

    protected function document(): string
    {
        return <<<'GRAPHQL'
            query SmartMeterTelemetry($deviceId: String!, $start: DateTime, $end: DateTime, $grouping: TelemetryGrouping) {
              smartMeterTelemetry(deviceId: $deviceId, start: $start, end: $end, grouping: $grouping) {
                readAt
                consumption
                export
                demand
                consumptionDelta
                costDeltaWithTax
              }
            }
            GRAPHQL;
    }

    protected function variables(): array
    {
        return array_filter([
            'deviceId' => $this->deviceId,
            'start' => $this->start?->toIso8601ZuluString(),
            'end' => $this->end?->toIso8601ZuluString(),
            'grouping' => $this->grouping,
        ], fn ($value) => $value !== null);
    }
}
