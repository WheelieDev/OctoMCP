<?php

namespace App\Octopus\Requests;

use App\Enums\Fuel;
use App\Octopus\OctopusMeter;
use Illuminate\Support\Collection;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET /v1/accounts/{account_number}/: the account's properties, with their
 * electricity and gas meter points, meters and tariff agreements.
 *
 * Hand-written because Octopus's OpenAPI spec leaves this endpoint out.
 */
class RetrieveAccount extends Request
{
    protected Method $method = Method::GET;

    public function __construct(protected readonly string $accountNumber) {}

    public function resolveEndpoint(): string
    {
        return '/v1/accounts/'.rawurlencode($this->accountNumber).'/';
    }

    /**
     * The meters at the account's current property (the one not moved out of).
     *
     * @return Collection<int, OctopusMeter>
     */
    public function createDtoFromResponse(Response $response): Collection
    {
        return collect($response->json('properties', []))
            ->filter(fn (array $property) => blank($property['moved_out_at'] ?? null))
            ->flatMap(fn (array $property) => [
                ...$this->metersFrom($property['electricity_meter_points'] ?? [], Fuel::Electricity, 'mpan'),
                ...$this->metersFrom($property['gas_meter_points'] ?? [], Fuel::Gas, 'mprn'),
            ])
            ->unique(fn (OctopusMeter $meter) => $meter->key())
            ->values();
    }

    /**
     * @param  array<int, array<string, mixed>>  $meterPoints
     * @return array<int, OctopusMeter>
     */
    private function metersFrom(array $meterPoints, Fuel $fuel, string $pointNumberField): array
    {
        $meters = [];

        foreach ($meterPoints as $meterPoint) {
            foreach ($meterPoint['meters'] ?? [] as $meter) {
                if (blank($meter['serial_number'] ?? null) || blank($meterPoint[$pointNumberField] ?? null)) {
                    continue;
                }

                $meters[] = new OctopusMeter(
                    fuel: $fuel,
                    pointNumber: (string) $meterPoint[$pointNumberField],
                    serialNumber: (string) $meter['serial_number'],
                    isExport: (bool) ($meterPoint['is_export'] ?? false),
                );
            }
        }

        return $meters;
    }
}
