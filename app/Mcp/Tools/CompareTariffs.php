<?php

namespace App\Mcp\Tools;

use App\Energy\EnergyAccount;
use App\Energy\Period;
use App\Energy\TariffComparison;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('compare_tariffs')]
#[Description('Compares what the user actually paid for electricity over a range of UK days with what the same half-hourly usage would have cost on each electricity tariff Octopus offers now in their region (Agile, Go, Cosy, fixed and flexible tariffs). Use it to answer "would I save on another tariff?". Needs a smart meter; takes a few seconds the first time.')]
#[IsReadOnly]
#[IsIdempotent]
class CompareTariffs extends OctopusTool
{
    public function __construct(private readonly TariffComparison $comparison) {}

    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        $meter = $account->meter(self::optionalInt($request, 'meter_id'), mustBeElectricityImport: true);
        $period = Period::ofDays($request->get('from'), $request->get('to'), defaultDays: 30, maxDays: 92);

        return Response::structured($this->comparison->compare($account, $meter, $period));
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'meter_id' => $schema->integer()->description('An electricity import meter_id from get_my_meters. Defaults to the electricity import meter.'),
            'from' => $schema->string()->format('date')->description('First UK day, as YYYY-MM-DD. Defaults to 30 days before "to". At most 92 days.'),
            'to' => $schema->string()->format('date')->description('Last UK day, inclusive, as YYYY-MM-DD. Defaults to yesterday.'),
        ];
    }
}
