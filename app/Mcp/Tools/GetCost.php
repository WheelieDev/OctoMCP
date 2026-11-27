<?php

namespace App\Mcp\Tools;

use App\Energy\CostCalculator;
use App\Energy\EnergyAccount;
use App\Energy\EnergyException;
use App\Energy\NightWindow;
use App\Energy\Period;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_cost')]
#[Description('Works out what a meter\'s energy cost over a range of UK days (or, for an export meter, what it earned), in pounds including VAT. Each half-hour is priced at the rate in force then, so it is accurate for Agile, Go and other time-of-use tariffs, Economy 7 and across tariff changes; daily standing charges are included. Returns totals and a breakdown per day. Octopus has readings for smart meters only, usually up to the end of yesterday.')]
#[IsReadOnly]
#[IsIdempotent]
class GetCost extends OctopusTool
{
    public function __construct(private readonly CostCalculator $costs) {}

    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        $gasUnit = $request->get('gas_unit') ?? 'm3';

        if (! in_array($gasUnit, ['m3', 'kwh'], true)) {
            throw new EnergyException('"gas_unit" must be m3 or kwh.');
        }

        $meter = $account->meter(self::optionalInt($request, 'meter_id'));
        $period = Period::ofDays($request->get('from'), $request->get('to'), defaultDays: 7, maxDays: 93);

        $nightWindow = $request->get('night_start') === null && $request->get('night_end') === null
            ? null
            : NightWindow::fromTimes($request->get('night_start'), $request->get('night_end'));

        return Response::structured($this->costs->forMeter($account, $meter, $period, $gasUnit, $nightWindow));
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'meter_id' => $schema->integer()->description('A meter_id from get_my_meters. Defaults to the electricity import meter.'),
            'from' => $schema->string()->format('date')->description('First UK day, as YYYY-MM-DD. Defaults to a week before "to". At most 93 days.'),
            'to' => $schema->string()->format('date')->description('Last UK day, inclusive, as YYYY-MM-DD. Defaults to yesterday.'),
            'gas_unit' => $schema->string()->enum(['m3', 'kwh'])->description('What a gas meter reports in: m3 for SMETS2 meters (the default), kwh for SMETS1.'),
            'night_start' => $schema->string()->description('For Economy 7: when the night rate starts, as HH:MM in GMT (e.g. 00:30). Overrides the night hours saved for the meter; give night_end too.'),
            'night_end' => $schema->string()->description('For Economy 7: when the night rate ends, as HH:MM in GMT (e.g. 07:30).'),
        ];
    }
}
