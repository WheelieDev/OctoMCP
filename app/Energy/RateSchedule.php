<?php

namespace App\Energy;

use Carbon\CarbonImmutable;

/**
 * Prices that each hold for a period, such as unit rates in pence per kWh or
 * standing charges in pence per day, as Octopus publishes them.
 */
final readonly class RateSchedule implements UnitPrices
{
    /**
     * @param  list<array{value: float, from: CarbonImmutable, to: ?CarbonImmutable}>  $periods  oldest first
     */
    private function __construct(private array $periods) {}

    /**
     * @param  array<int, array<string, mixed>>  $results  Octopus's rate results
     */
    public static function fromOctopus(array $results): self
    {
        $periods = collect($results)
            // Some tariffs price direct debit and other payment methods separately.
            ->filter(fn (array $rate) => in_array($rate['payment_method'] ?? null, [null, 'DIRECT_DEBIT'], true))
            ->map(fn (array $rate) => [
                'value' => (float) $rate['value_inc_vat'],
                'from' => CarbonImmutable::parse($rate['valid_from'] ?? '1970-01-01T00:00:00Z'),
                'to' => blank($rate['valid_to'] ?? null) ? null : CarbonImmutable::parse($rate['valid_to']),
            ])
            ->sortBy(fn (array $period) => $period['from']->getTimestamp())
            ->values()
            ->all();

        return new self($periods);
    }

    public function isEmpty(): bool
    {
        return $this->periods === [];
    }

    /**
     * @return list<array{value: float, from: CarbonImmutable, to: ?CarbonImmutable}>
     */
    public function periods(): array
    {
        return $this->periods;
    }

    /**
     * The price in force at the moment, or null when none was published for it.
     */
    public function valueAt(CarbonImmutable $moment): ?float
    {
        $timestamp = $moment->getTimestamp();
        $low = 0;
        $high = count($this->periods) - 1;

        // The latest period that started at or before the moment.
        $found = null;
        while ($low <= $high) {
            $middle = intdiv($low + $high, 2);

            if ($this->periods[$middle]['from']->getTimestamp() <= $timestamp) {
                $found = $middle;
                $low = $middle + 1;
            } else {
                $high = $middle - 1;
            }
        }

        if ($found === null) {
            return null;
        }

        $period = $this->periods[$found];

        return $period['to'] === null || $timestamp < $period['to']->getTimestamp() ? $period['value'] : null;
    }

    /**
     * Like valueAt, but for a moment before the tariff's first published price
     * it uses the price at the same UK time of day on the tariff's first full
     * day, so a tariff launched recently can still be costed for past usage.
     *
     * @param  bool  $estimated  set to true when the fallback was used
     */
    public function valueAtOrTypical(CarbonImmutable $moment, bool &$estimated = false): ?float
    {
        $value = $this->valueAt($moment);

        if ($value !== null || $this->isEmpty() || $moment->gte($this->periods[0]['from'])) {
            return $value;
        }

        $estimated = true;
        $local = $moment->setTimezone(Period::TIMEZONE);
        $firstFullDay = $this->periods[0]['from']->setTimezone(Period::TIMEZONE)->addDay()->startOfDay();

        return $this->valueAt($firstFullDay->setTime($local->hour, $local->minute)->utc())
            ?? $this->periods[0]['value'];
    }
}
