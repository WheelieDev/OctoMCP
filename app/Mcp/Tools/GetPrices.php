<?php

namespace App\Mcp\Tools;

use App\Energy\EnergyAccount;
use App\Energy\EnergyException;
use App\Energy\Period;
use App\Energy\Prices;
use App\Energy\TwoRatePrices;
use App\Energy\UnitPrices;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Throwable;

#[Name('get_prices')]
#[Description('Gets the unit prices (pence per kWh, including VAT) on the tariff a meter is on now (for Economy 7, the day and night rates with their hours), from now until the end of tomorrow by default, plus the daily standing charge. For Agile and other time-of-use tariffs it also finds the cheapest block of time, such as when to run the dishwasher or charge a car. Agile prices for the next day are usually published around 4pm UK time.')]
#[IsReadOnly]
#[IsIdempotent]
class GetPrices extends OctopusTool
{
    private const MAX_DAYS = 7;

    public function __construct(private readonly Prices $prices) {}

    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        $meter = $account->meter(self::optionalInt($request, 'meter_id'));
        $tariff = $account->currentAgreement($meter)->tariff;

        $from = $this->moment($request->get('from'), 'from') ?? CarbonImmutable::now(Period::TIMEZONE);
        $from = $from->setMinute($from->minute < 30 ? 0 : 30)->startOfMinute();
        $to = $this->moment($request->get('to'), 'to') ?? CarbonImmutable::tomorrow(Period::TIMEZONE)->addDay();

        if ($from->gte($to)) {
            throw new EnergyException('"from" must be before "to".');
        }

        if ($from->diffInDays($to) > self::MAX_DAYS) {
            throw new EnergyException('Choose a range of at most '.self::MAX_DAYS.' days.');
        }

        $period = Period::between($from, $to);
        $rates = $this->prices->unitPrices($tariff, $period, $account->nightWindow($meter));
        $standing = $this->prices->standingCharges($tariff, Period::between(CarbonImmutable::today(Period::TIMEZONE), CarbonImmutable::tomorrow(Period::TIMEZONE)));

        $slots = $this->halfHourSlots($rates, $from, $to);
        $blockHours = $request->get('cheapest_block_hours');

        return Response::structured([
            'meter_id' => $meter->id,
            'tariff_code' => $tariff->code,
            'product_code' => $tariff->productCode,
            'economy_7_night_window' => $rates instanceof TwoRatePrices ? $rates->window->toArray() : null,
            'direction' => $meter->is_export ? 'export (what you are paid per kWh)' : 'import',
            ...$period->toArray(),
            'standing_charge_pence_per_day' => ($charge = $standing->valueAt(CarbonImmutable::now())) === null ? null : round($charge, 2),
            'lowest_pence_per_kwh' => $slots === [] ? null : round(min(array_column($slots, 'value')), 2),
            'highest_pence_per_kwh' => $slots === [] ? null : round(max(array_column($slots, 'value')), 2),
            'prices_published_until' => $slots === [] ? null : end($slots)['to']->setTimezone(Period::TIMEZONE)->toIso8601String(),
            'cheapest_block' => $blockHours === null ? null : $this->cheapestBlock($slots, (float) $blockHours, $meter->is_export),
            'prices' => $this->pricePeriods($slots),
        ]);
    }

    /**
     * The range's half-hours that have a published price.
     *
     * @return list<array{from: CarbonImmutable, to: CarbonImmutable, value: float}>
     */
    private function halfHourSlots(UnitPrices $rates, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $slots = [];

        for ($slot = $from->utc(); $slot->lt($to); $slot = $slot->addMinutes(30)) {
            $value = $rates->valueAt($slot);

            if ($value !== null) {
                $slots[] = ['from' => $slot, 'to' => $slot->addMinutes(30), 'value' => $value];
            }
        }

        return $slots;
    }

    /**
     * Consecutive half-hours at the same price, merged into one period each.
     *
     * @param  list<array{from: CarbonImmutable, to: CarbonImmutable, value: float}>  $slots
     * @return list<array{from: string, to: string, pence_per_kwh: float}>
     */
    private function pricePeriods(array $slots): array
    {
        $periods = [];

        foreach ($slots as $slot) {
            $last = array_key_last($periods);

            if ($last !== null && $periods[$last]['to']->eq($slot['from']) && $periods[$last]['value'] === $slot['value']) {
                $periods[$last]['to'] = $slot['to'];

                continue;
            }

            $periods[] = $slot;
        }

        return array_map(fn (array $period) => [
            'from' => $period['from']->setTimezone(Period::TIMEZONE)->toIso8601String(),
            'to' => $period['to']->setTimezone(Period::TIMEZONE)->toIso8601String(),
            'pence_per_kwh' => round($period['value'], 2),
        ], $periods);
    }

    /**
     * The run of consecutive half-hours with the lowest average price (the
     * highest, for an export meter).
     *
     * @param  list<array{from: CarbonImmutable, to: CarbonImmutable, value: float}>  $slots
     * @return array<string, mixed>
     */
    private function cheapestBlock(array $slots, float $hours, bool $isExport): array
    {
        $length = (int) round($hours * 2);

        if ($length < 1 || $length > 48) {
            throw new EnergyException('"cheapest_block_hours" must be between 0.5 and 24.');
        }

        $best = null;

        for ($start = 0; $start + $length <= count($slots); $start++) {
            $block = array_slice($slots, $start, $length);

            // Only consecutive half-hours count as one block.
            if (! $block[$length - 1]['from']->eq($block[0]['from']->addMinutes(30 * ($length - 1)))) {
                continue;
            }

            $average = array_sum(array_column($block, 'value')) / $length;

            if ($best === null || ($isExport ? $average > $best['average'] : $average < $best['average'])) {
                $best = ['from' => $block[0]['from'], 'to' => $block[$length - 1]['to'], 'average' => $average];
            }
        }

        if ($best === null) {
            return ['hours' => $hours, 'found' => false, 'reason' => 'Not enough published prices in the range for a block that long.'];
        }

        return [
            'hours' => $hours,
            'found' => true,
            'from' => $best['from']->setTimezone(Period::TIMEZONE)->toIso8601String(),
            'to' => $best['to']->setTimezone(Period::TIMEZONE)->toIso8601String(),
            'average_pence_per_kwh' => round($best['average'], 2),
        ];
    }

    /**
     * @throws EnergyException
     */
    private function moment(?string $value, string $name): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, Period::TIMEZONE);
        } catch (Throwable) {
            throw new EnergyException("\"{$name}\" must be a date and time like 2026-11-28T16:00.");
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'meter_id' => $schema->integer()->description('A meter_id from get_my_meters. Defaults to the electricity import meter.'),
            'from' => $schema->string()->description('Start, as an ISO 8601 date and time (UK time if no offset is given). Defaults to now.'),
            'to' => $schema->string()->description('End, as an ISO 8601 date and time. Defaults to the end of tomorrow. At most 7 days after "from".'),
            'cheapest_block_hours' => $schema->number()->description('Find the cheapest run of this many consecutive hours (0.5 to 24), e.g. 2 for a dishwasher cycle. For an export meter it finds the best-paid run instead.'),
        ];
    }
}
