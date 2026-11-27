<?php

namespace App\Energy;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Models\User;
use App\Octopus\Agreement;
use App\Octopus\OctopusConnector;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * One user's Octopus account: their saved meters, and Octopus access with
 * their own API key, so they only ever see their own data.
 */
class EnergyAccount
{
    private const AGREEMENTS_CACHE_SECONDS = 3600;

    private ?OctopusConnector $octopus = null;

    private function __construct(private readonly User $user) {}

    /**
     * @throws EnergyException when the user has not connected Octopus yet
     */
    public static function for(?User $user): self
    {
        if ($user === null || ! $user->hasConnectedOctopus() || $user->meters()->doesntExist()) {
            throw new EnergyException('Your Octopus account is not connected to Octo MCP yet. Connect it at '.route('setup.connect').' and try again.');
        }

        return new self($user);
    }

    public function octopus(): OctopusConnector
    {
        return $this->octopus ??= new OctopusConnector($this->user->octopus_api_key);
    }

    /**
     * @return Collection<int, Meter>
     */
    public function meters(): Collection
    {
        return $this->user->meters()->oldest('id')->get();
    }

    /**
     * The meter with the ID, or by default the user's first electricity import meter.
     *
     * @throws EnergyException
     */
    public function meter(?int $id = null, bool $mustBeElectricityImport = false): Meter
    {
        $meters = $this->meters();

        $meter = $id === null
            ? $meters->first(fn (Meter $meter) => $meter->fuel === Fuel::Electricity && ! $meter->is_export) ?? $meters->first()
            : $meters->firstWhere('id', $id);

        if ($meter === null) {
            throw new EnergyException("You have no meter with ID {$id}. Use get_my_meters to list your meters.");
        }

        if ($mustBeElectricityImport && ($meter->fuel !== Fuel::Electricity || $meter->is_export)) {
            throw new EnergyException('This only works for an electricity import meter.');
        }

        return $meter;
    }

    /**
     * The meter point's tariff history, oldest first.
     *
     * @return Collection<int, Agreement>
     */
    public function agreements(Meter $meter): Collection
    {
        $agreements = Cache::remember(
            "octopus:agreements:meter:{$meter->id}",
            self::AGREEMENTS_CACHE_SECONDS,
            fn () => $this->octopus()
                ->retrieveAccount($this->user->octopus_account_number)
                ->dto()
                ->agreementsFor($meter->fuel, $meter->point_number)
                ->map->toArray()
                ->all(),
        );

        return collect($agreements)
            ->map(fn (array $agreement) => Agreement::fromArray($agreement))
            ->sortBy(fn (Agreement $agreement) => $agreement->validFrom->getTimestamp())
            ->values();
    }

    public function agreementAt(Meter $meter, CarbonImmutable $moment): ?Agreement
    {
        return $this->agreements($meter)->first(fn (Agreement $agreement) => $agreement->covers($moment));
    }

    /**
     * @throws EnergyException
     */
    public function currentAgreement(Meter $meter): Agreement
    {
        return $this->agreementAt($meter, CarbonImmutable::now())
            ?? throw new EnergyException('Octopus has no current tariff for this meter.');
    }
}
