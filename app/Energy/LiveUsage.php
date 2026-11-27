<?php

namespace App\Energy;

use App\Models\Meter;
use App\Octopus\GraphQL\GraphQLError;
use App\Octopus\GraphQL\SmartMeterTelemetry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Live readings from an Octopus Home Mini, through Octopus's GraphQL API. A
 * Home Mini sends electricity readings about every 10 seconds and gas
 * readings about every 30 minutes.
 */
class LiveUsage
{
    /** TelemetryGrouping values by the names the MCP tools use. */
    public const GROUPINGS = [
        'ten_seconds' => 'TEN_SECONDS',
        'minute' => 'ONE_MINUTE',
        'five_minutes' => 'FIVE_MINUTES',
        'half_hour' => 'HALF_HOURLY',
        'hour' => 'HOURLY',
    ];

    private const NO_HOME_MINI = 'Octopus has no live readings for this meter. They need an Octopus Home Mini paired with the smart meter: see https://octopus.energy/blog/octopus-home-mini/. Use get_consumption for readings up to yesterday instead.';

    /**
     * The most recent reading the Home Mini sent.
     *
     * @throws EnergyException
     */
    public function latest(EnergyAccount $account, Meter $meter): TelemetryReading
    {
        return $this->telemetry($account, $meter)->last()
            ?? throw new EnergyException(self::NO_HOME_MINI);
    }

    /**
     * Every reading in the range, grouped, oldest first.
     *
     * @param  string  $grouping  a key of GROUPINGS
     * @return Collection<int, TelemetryReading>
     *
     * @throws EnergyException
     */
    public function between(EnergyAccount $account, Meter $meter, CarbonImmutable $start, CarbonImmutable $end, string $grouping): Collection
    {
        return $this->telemetry($account, $meter, $start, $end, self::GROUPINGS[$grouping]);
    }

    /**
     * @return Collection<int, TelemetryReading>
     *
     * @throws EnergyException
     */
    private function telemetry(EnergyAccount $account, Meter $meter, ?CarbonImmutable $start = null, ?CarbonImmutable $end = null, ?string $grouping = null): Collection
    {
        try {
            $deviceId = $account->smartDeviceId($meter) ?? throw new EnergyException(self::NO_HOME_MINI);

            $telemetry = $account->octopusGraphQL()->fetch(new SmartMeterTelemetry($deviceId, $start?->utc(), $end?->utc(), $grouping))['smartMeterTelemetry'] ?? [];
        } catch (GraphQLError $error) {
            throw new EnergyException($this->messageFor($error), previous: $error);
        }

        return collect($telemetry)
            ->filter(fn ($reading) => is_array($reading) && filled($reading['readAt'] ?? null))
            ->map(fn (array $reading) => TelemetryReading::fromOctopus($reading))
            ->sortBy(fn (TelemetryReading $reading) => $reading->readAt->getTimestamp())
            ->values();
    }

    private function messageFor(GraphQLError $error): string
    {
        if ($error->isRejectedApiKey()) {
            return 'Octopus rejected the saved API key. Update it at '.route('setup.connect').' and try again.';
        }

        return match ($error->errorCode) {
            'KT-GB-4039', 'KT-GB-4050', 'KT-GB-4056' => self::NO_HOME_MINI,
            'KT-GB-4051' => 'Octopus does not keep live readings that far back. Choose a shorter period, or use get_consumption for older readings.',
            'KT-GB-4042' => 'Octopus is limiting how often live readings can be fetched. Wait a minute and try again.',
            default => 'Octopus could not provide live readings just now. Try again in a moment.',
        };
    }
}
