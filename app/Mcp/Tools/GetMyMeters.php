<?php

namespace App\Mcp\Tools;

use App\Energy\EnergyAccount;
use App\Models\Meter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_my_meters')]
#[Description('Lists the user\'s Octopus Energy meters (electricity import, electricity export and gas) with the tariff each is on now. Call this first: the other tools take a meter_id from it.')]
#[IsReadOnly]
#[IsIdempotent]
class GetMyMeters extends OctopusTool
{
    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        $now = CarbonImmutable::now();

        return Response::structured([
            'meters' => $account->meters()->map(function (Meter $meter) use ($account, $now) {
                $agreement = $account->agreementAt($meter, $now);

                return [
                    'meter_id' => $meter->id,
                    'fuel' => $meter->fuel->value,
                    'direction' => $meter->is_export ? 'export' : 'import',
                    'meter_point_number' => $meter->point_number,
                    'serial_number' => $meter->serial_number,
                    'current_tariff' => $agreement === null ? null : [
                        'tariff_code' => $agreement->tariff->code,
                        'product_code' => $agreement->tariff->productCode,
                        'region' => $agreement->tariff->region,
                        'rates' => $agreement->tariff->isMultiRate() ? 'day and night' : 'single',
                        'since' => $agreement->validFrom->toIso8601String(),
                        'until' => $agreement->validTo?->toIso8601String(),
                    ],
                    'economy_7_night_window' => $agreement?->tariff->isMultiRate() ? $account->nightWindow($meter)->toArray() : null,
                ];
            })->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
