<?php

namespace App\Octopus;

use App\Enums\Fuel;
use Illuminate\Support\Collection;

/**
 * What the account endpoint says about the account's current property: its
 * meters, and each meter point's tariff history.
 */
final readonly class OctopusAccount
{
    /**
     * @param  Collection<int, OctopusMeter>  $meters
     * @param  array<string, list<Agreement>>  $agreements  keyed by "fuel:point number"
     */
    public function __construct(
        public Collection $meters,
        private array $agreements,
    ) {}

    /**
     * @return Collection<int, Agreement>
     */
    public function agreementsFor(Fuel $fuel, string $pointNumber): Collection
    {
        return collect($this->agreements["{$fuel->value}:{$pointNumber}"] ?? []);
    }
}
