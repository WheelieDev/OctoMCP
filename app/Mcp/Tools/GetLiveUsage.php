<?php

namespace App\Mcp\Tools;

use App\Energy\EnergyAccount;
use App\Energy\EnergyException;
use App\Energy\LiveUsage;
use App\Energy\Period;
use App\Energy\TelemetryReading;
use App\Enums\Fuel;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_live_usage')]
#[Description('Gets live readings from the user\'s Octopus Home Mini: by default the latest reading, with the power being drawn right now in watts; with "minutes", every reading over that many recent minutes with the kWh used and its cost. Electricity readings arrive about every 10 seconds, gas about every 30 minutes. It only works if the user has a Home Mini; for anything before today use get_consumption.')]
#[IsReadOnly]
class GetLiveUsage extends OctopusTool
{
    /** The most minutes each grouping covers, so a response stays a reasonable size. */
    private const MAX_MINUTES = ['ten_seconds' => 60, 'minute' => 360, 'five_minutes' => 1440, 'half_hour' => 10080, 'hour' => 10080];

    /** A latest electricity reading older than this means the Home Mini has stopped sending. */
    private const STALE_ELECTRICITY_SECONDS = 300;

    private const STALE_GAS_SECONDS = 3600;

    public function __construct(private readonly LiveUsage $liveUsage) {}

    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        $meter = $account->meter(self::optionalInt($request, 'meter_id'));
        $minutes = self::optionalInt($request, 'minutes');

        $summary = [
            'meter_id' => $meter->id,
            'fuel' => $meter->fuel->value,
            'direction' => $meter->is_export ? 'export' : 'import',
        ];

        if ($minutes === null) {
            return Response::structured([...$summary, 'latest' => $this->latest($this->liveUsage->latest($account, $meter), $meter->fuel)]);
        }

        $grouping = $request->get('grouping') ?? $this->defaultGrouping($minutes);

        if (! array_key_exists($grouping, self::MAX_MINUTES)) {
            throw new EnergyException('"grouping" must be one of '.implode(', ', array_keys(self::MAX_MINUTES)).'.');
        }

        if ($minutes < 1 || $minutes > self::MAX_MINUTES[$grouping]) {
            throw new EnergyException("With grouping {$grouping}, \"minutes\" must be from 1 to ".self::MAX_MINUTES[$grouping].'.');
        }

        $end = CarbonImmutable::now();
        $start = $end->subMinutes($minutes);
        $readings = $this->liveUsage->between($account, $meter, $start, $end, $grouping);

        return Response::structured([
            ...$summary,
            'grouping' => $grouping,
            'from' => $start->setTimezone(Period::TIMEZONE)->toIso8601String(),
            'to' => $end->setTimezone(Period::TIMEZONE)->toIso8601String(),
            'total_kwh' => round($readings->sum(fn (TelemetryReading $reading) => $reading->consumptionKwh ?? 0), 3),
            'total_cost_pence' => round($readings->sum(fn (TelemetryReading $reading) => $reading->costPence ?? 0), 2),
            'readings' => $readings->map(fn (TelemetryReading $reading) => [
                'read_at' => $reading->readAt->setTimezone(Period::TIMEZONE)->toIso8601String(),
                'kwh' => self::rounded($reading->consumptionKwh, 4),
                'cost_pence' => self::rounded($reading->costPence, 3),
                'demand_watts' => self::rounded($reading->demandWatts, 0),
            ])->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function latest(TelemetryReading $reading, Fuel $fuel): array
    {
        $secondsAgo = max(0, (int) $reading->readAt->diffInSeconds(CarbonImmutable::now(), absolute: true));

        return [
            'read_at' => $reading->readAt->setTimezone(Period::TIMEZONE)->toIso8601String(),
            'seconds_ago' => $secondsAgo,
            'is_stale' => $secondsAgo > ($fuel === Fuel::Electricity ? self::STALE_ELECTRICITY_SECONDS : self::STALE_GAS_SECONDS),
            'demand_watts' => self::rounded($reading->demandWatts, 0),
            'meter_reading_kwh' => self::rounded($reading->meterReadingKwh, 3),
            'export_meter_reading_kwh' => self::rounded($reading->exportReadingKwh, 3),
        ];
    }

    private function defaultGrouping(int $minutes): string
    {
        return match (true) {
            $minutes <= self::MAX_MINUTES['minute'] => 'minute',
            $minutes <= self::MAX_MINUTES['five_minutes'] => 'five_minutes',
            default => 'half_hour',
        };
    }

    private static function rounded(?float $value, int $precision): int|float|null
    {
        return $value === null ? null : ($precision === 0 ? (int) round($value) : round($value, $precision));
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'meter_id' => $schema->integer()->description('A meter_id from get_my_meters. Defaults to the electricity import meter.'),
            'minutes' => $schema->integer()->description('Return every reading over this many recent minutes, instead of only the latest. At most 60 for ten_seconds, 360 for minute, 1440 for five_minutes and 10080 (a week) for half_hour and hour.'),
            'grouping' => $schema->string()->enum(array_keys(self::MAX_MINUTES))->description('How to group readings when "minutes" is given. Defaults to minute up to 6 hours, five_minutes up to a day and half_hour beyond.'),
        ];
    }
}
