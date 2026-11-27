<?php

namespace App\Energy;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Models\User;
use App\Octopus\Agreement;
use App\Octopus\GraphQL\GraphQLError;
use App\Octopus\GraphQL\RetrieveApplicableRates;
use App\Octopus\GraphQL\RetrieveSmartDevices;
use App\Octopus\OctopusConnector;
use App\Octopus\OctopusGraphQLConnector;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;

/**
 * One user's Octopus account: their saved meters, and Octopus access with
 * their own API key, so they only ever see their own data.
 */
class EnergyAccount
{
    private const AGREEMENTS_CACHE_SECONDS = 3600;

    private const SMART_DEVICES_CACHE_SECONDS = 86400;

    private const NO_SMART_DEVICES_CACHE_SECONDS = 600;

    private const NIGHT_WINDOW_CACHE_SECONDS = 86400;

    /** How many days of billed rates to read the night hours from. */
    private const NIGHT_WINDOW_DAYS = 2;

    private ?OctopusConnector $octopus = null;

    private ?OctopusGraphQLConnector $octopusGraphQL = null;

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

    public function accountNumber(): string
    {
        return $this->user->octopus_account_number;
    }

    public function octopusGraphQL(): OctopusGraphQLConnector
    {
        return $this->octopusGraphQL ??= new OctopusGraphQLConnector($this->user->octopus_api_key);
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

    /**
     * The ID of the smart meter device (ESME or GSME) behind the meter, which
     * live readings from an Octopus Home Mini are looked up by, or null when
     * Octopus knows of none.
     */
    public function smartDeviceId(Meter $meter): ?string
    {
        $key = "octopus:smart-devices:user:{$this->user->id}";
        $devices = Cache::get($key);

        if (! is_array($devices)) {
            $devices = $this->smartDevicesFromOctopus();

            // Check again sooner when there are none, in case one is being set up.
            Cache::put($key, $devices, $devices === [] ? self::NO_SMART_DEVICES_CACHE_SECONDS : self::SMART_DEVICES_CACHE_SECONDS);
        }

        return $devices["{$meter->fuel->value}:{$meter->point_number}:{$meter->serial_number}"] ?? null;
    }

    /**
     * @return array<string, string> "fuel:point number:serial number" => device ID
     */
    private function smartDevicesFromOctopus(): array
    {
        $account = $this->octopusGraphQL()->fetch(new RetrieveSmartDevices($this->accountNumber()))['account'] ?? [];
        $devices = [];

        foreach ($account['electricityAgreements'] ?? [] as $agreement) {
            foreach ($agreement['meterPoint']['meters'] ?? [] as $meter) {
                $deviceId = $meter['smartImportElectricityMeter']['deviceId'] ?? $meter['smartExportElectricityMeter']['deviceId'] ?? null;

                if (filled($deviceId)) {
                    $devices[Fuel::Electricity->value.":{$agreement['meterPoint']['mpan']}:{$meter['serialNumber']}"] = $deviceId;
                }
            }
        }

        foreach ($account['gasAgreements'] ?? [] as $agreement) {
            foreach ($agreement['meterPoint']['meters'] ?? [] as $meter) {
                $deviceId = $meter['smartGasMeter']['deviceId'] ?? null;

                if (filled($deviceId)) {
                    $devices[Fuel::Gas->value.":{$agreement['meterPoint']['mprn']}:{$meter['serialNumber']}"] = $deviceId;
                }
            }
        }

        return $devices;
    }

    /**
     * The meter's Economy 7 night hours: the times Octopus bills its night
     * rate if it is on a two-rate tariff now and Octopus shows them, or else
     * the most common window.
     */
    public function nightWindow(Meter $meter): NightWindow
    {
        $fromOctopus = $this->agreementAt($meter, CarbonImmutable::now())?->tariff->isMultiRate()
            ? $this->nightWindowFromOctopus($meter)
            : null;

        return $fromOctopus ?? NightWindow::default();
    }

    private function nightWindowFromOctopus(Meter $meter): ?NightWindow
    {
        $key = "octopus:night-window:meter:{$meter->id}";
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached === [] ? null : NightWindow::fromOctopusTimes($cached['start'], $cached['end']);
        }

        $end = CarbonImmutable::today('UTC');
        $start = $end->subDays(self::NIGHT_WINDOW_DAYS);

        try {
            $rates = $this->octopusGraphQL()->fetch(new RetrieveApplicableRates($this->accountNumber(), $meter->point_number, $start, $end))['applicableRates']['edges'] ?? [];
        } catch (GraphQLError|RequestException|FatalRequestException) {
            // Use the default for now, and ask Octopus again next time.
            return null;
        }

        $window = NightWindow::fromApplicableRates(collect($rates)->pluck('node')->filter()->all(), $start, $end);

        Cache::put($key, $window === null ? [] : ['start' => $window->start(), 'end' => $window->end()], self::NIGHT_WINDOW_CACHE_SECONDS);

        return $window;
    }
}
