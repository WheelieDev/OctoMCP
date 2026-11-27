<?php

namespace App\Octopus;

use App\Enums\Fuel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Exceptions\Request\Statuses\ForbiddenException;
use Saloon\Exceptions\Request\Statuses\NotFoundException;
use Saloon\Exceptions\Request\Statuses\UnauthorizedException;
use Throwable;

/**
 * Looks up the meters on an Octopus account, which also proves that the API
 * key and account number belong together.
 *
 * Octopus keeps listing a meter after it has been replaced (say, by a smart
 * meter) and has no field saying so, so each meter's latest reading is fetched
 * too: a meter with no readings on a meter point where another meter has some
 * is treated as replaced and left out.
 */
class AccountMeters
{
    /**
     * @return Collection<int, OctopusMeter>
     *
     * @throws OctopusCredentialsRejected when Octopus refuses the key or cannot find the account with it
     * @throws RequestException|FatalRequestException when Octopus cannot be reached or errors
     */
    public function lookUp(string $apiKey, string $accountNumber): Collection
    {
        $octopus = new OctopusConnector($apiKey);

        try {
            $account = $octopus->retrieveAccount($accountNumber)->dto();
        } catch (UnauthorizedException|ForbiddenException|NotFoundException $exception) {
            throw new OctopusCredentialsRejected(previous: $exception);
        }

        $now = CarbonImmutable::now();

        return $this->withoutReplacedMeters(
            $account->meters->map(fn (OctopusMeter $meter) => $meter
                ->withReadings(...$this->readingsFor($octopus, $meter))
                ->withTwoRate((bool) $account->agreementsFor($meter->fuel, $meter->pointNumber)
                    ->first(fn (Agreement $agreement) => $agreement->covers($now))?->tariff->isMultiRate())),
        );
    }

    /**
     * @param  Collection<int, OctopusMeter>  $meters
     * @return Collection<int, OctopusMeter>
     */
    private function withoutReplacedMeters(Collection $meters): Collection
    {
        return $meters
            ->groupBy(fn (OctopusMeter $meter) => $meter->fuel->value.':'.$meter->pointNumber)
            ->flatMap(function (Collection $onOnePoint) {
                if ($onOnePoint->doesntContain(fn (OctopusMeter $meter) => $meter->hasReadings === true)) {
                    return $onOnePoint;
                }

                // Keep meters whose readings could not be checked, rather than hide a live one.
                return $onOnePoint->reject(fn (OctopusMeter $meter) => $meter->hasReadings === false);
            })
            ->values();
    }

    /**
     * Whether the meter has any readings and when the latest one ended, or
     * nulls when Octopus could not say.
     *
     * @return array{0: ?bool, 1: ?CarbonImmutable}
     */
    private function readingsFor(OctopusConnector $octopus, OctopusMeter $meter): array
    {
        try {
            $response = $meter->fuel === Fuel::Electricity
                ? $octopus->electricityMeterPoints()->electricityConsumption($meter->pointNumber, $meter->serialNumber, pageSize: 1)
                : $octopus->gasMeterPoints()->gasConsumption($meter->pointNumber, $meter->serialNumber, pageSize: 1);
        } catch (Throwable) {
            return [null, null];
        }

        $latest = $response->json('results.0.interval_end');

        return [is_string($latest), is_string($latest) ? CarbonImmutable::parse($latest) : null];
    }
}
