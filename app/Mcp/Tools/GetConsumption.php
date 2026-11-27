<?php

namespace App\Mcp\Tools;

use App\Energy\Consumption;
use App\Energy\EnergyAccount;
use App\Energy\EnergyException;
use App\Energy\Period;
use App\Energy\Reading;
use App\Enums\Fuel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_consumption')]
#[Description('Gets how much energy a meter used (or, for an export meter, exported) over a range of UK days, as totals per half-hour, hour, day, week or month. Octopus has readings for smart meters only, usually up to the end of yesterday. Electricity is in kWh; SMETS2 gas meters report m³.')]
#[IsReadOnly]
#[IsIdempotent]
class GetConsumption extends OctopusTool
{
    /** The most days per grouping, so a response stays a reasonable size. */
    private const MAX_DAYS = ['half_hour' => 7, 'hour' => 31, 'day' => 366, 'week' => 366, 'month' => 731];

    public function __construct(private readonly Consumption $consumption) {}

    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        $groupBy = $request->get('group_by') ?? 'day';

        if (! array_key_exists($groupBy, self::MAX_DAYS)) {
            throw new EnergyException('"group_by" must be one of half_hour, hour, day, week or month.');
        }

        $meter = $account->meter(self::optionalInt($request, 'meter_id'));
        $period = Period::ofDays($request->get('from'), $request->get('to'), defaultDays: $groupBy === 'half_hour' ? 1 : 7, maxDays: self::MAX_DAYS[$groupBy]);

        $readings = $this->consumption->readings($account->octopus(), $meter, $period, $groupBy === 'half_hour' ? null : $groupBy);

        return Response::structured([
            'meter_id' => $meter->id,
            'fuel' => $meter->fuel->value,
            'direction' => $meter->is_export ? 'export' : 'import',
            'unit' => $meter->fuel === Fuel::Electricity ? 'kWh' : 'm³ for SMETS2 gas meters, kWh for SMETS1',
            'group_by' => $groupBy,
            ...$period->toArray(),
            'total' => round($readings->sum(fn (Reading $reading) => $reading->value), 3),
            'readings' => $readings->map(fn (Reading $reading) => [
                'start' => $reading->start->setTimezone(Period::TIMEZONE)->toIso8601String(),
                'end' => $reading->end->setTimezone(Period::TIMEZONE)->toIso8601String(),
                'value' => round($reading->value, 3),
            ])->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'meter_id' => $schema->integer()->description('A meter_id from get_my_meters. Defaults to the electricity import meter.'),
            'from' => $schema->string()->format('date')->description('First UK day, as YYYY-MM-DD. Defaults to a week before "to" (a day for half_hour).'),
            'to' => $schema->string()->format('date')->description('Last UK day, inclusive, as YYYY-MM-DD. Defaults to yesterday.'),
            'group_by' => $schema->string()->enum(array_keys(self::MAX_DAYS))->description('How to total readings. Defaults to day. Ranges are limited to 7 days for half_hour, 31 for hour, a year for day and week, and two years for month.'),
        ];
    }
}
