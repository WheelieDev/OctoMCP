<?php

namespace App\Octopus\Requests;

use App\Enums\Fuel;
use App\Octopus\Agreement;
use App\Octopus\OctopusAccount;
use App\Octopus\OctopusMeter;
use App\Octopus\TariffCode;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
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
     * The meters and tariff history at the account's current property (the
     * one not moved out of).
     */
    public function createDtoFromResponse(Response $response): OctopusAccount
    {
        $meters = [];
        $agreements = [];

        foreach ($response->json('properties', []) as $property) {
            if (filled($property['moved_out_at'] ?? null)) {
                continue;
            }

            foreach ([[Fuel::Electricity, 'electricity_meter_points', 'mpan'], [Fuel::Gas, 'gas_meter_points', 'mprn']] as [$fuel, $field, $pointNumberField]) {
                foreach ($property[$field] ?? [] as $meterPoint) {
                    $pointNumber = (string) ($meterPoint[$pointNumberField] ?? '');

                    if ($pointNumber === '') {
                        continue;
                    }

                    foreach ($meterPoint['meters'] ?? [] as $meter) {
                        if (filled($meter['serial_number'] ?? null)) {
                            $meters[] = new OctopusMeter(
                                fuel: $fuel,
                                pointNumber: $pointNumber,
                                serialNumber: (string) $meter['serial_number'],
                                isExport: (bool) ($meterPoint['is_export'] ?? false),
                            );
                        }
                    }

                    $agreements["{$fuel->value}:{$pointNumber}"] = $this->agreementsFrom($meterPoint['agreements'] ?? []);
                }
            }
        }

        return new OctopusAccount(
            collect($meters)->unique(fn (OctopusMeter $meter) => $meter->key())->values(),
            $agreements,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $agreements
     * @return list<Agreement>
     */
    private function agreementsFrom(array $agreements): array
    {
        $parsed = [];

        foreach ($agreements as $agreement) {
            try {
                $parsed[] = new Agreement(
                    TariffCode::parse((string) ($agreement['tariff_code'] ?? '')),
                    CarbonImmutable::parse($agreement['valid_from']),
                    blank($agreement['valid_to'] ?? null) ? null : CarbonImmutable::parse($agreement['valid_to']),
                );
            } catch (InvalidArgumentException) {
                // A tariff code in a format we do not know: leave that period out.
            }
        }

        return $parsed;
    }
}
