<?php

namespace App\Energy;

use Carbon\CarbonImmutable;

/**
 * The hours an Economy 7 (or other two-rate) meter charges the night rate.
 *
 * Octopus's REST API publishes the day and night prices but not these hours,
 * which are set by the meter and kept in GMT all year, so in summer they run
 * an hour later on the clock. They come from the rates Octopus bills the
 * meter at (its GraphQL API), or are assumed to be the most common window.
 * Times are minutes past midnight GMT.
 */
final readonly class NightWindow
{
    public const DEFAULT_START = '00:30';

    public const DEFAULT_END = '07:30';

    /** Read from the rates Octopus bills the meter at. */
    public const SOURCE_OCTOPUS = 'octopus';

    /** Assumed: the most common Economy 7 window. */
    public const SOURCE_DEFAULT = 'default';

    public bool $isDefault;

    private function __construct(
        public int $startMinute,
        public int $endMinute,
        public string $source,
    ) {
        $this->isDefault = $source === self::SOURCE_DEFAULT;
    }

    public static function default(): self
    {
        return new self(self::minutes(self::DEFAULT_START), self::minutes(self::DEFAULT_END), self::SOURCE_DEFAULT);
    }

    /**
     * The night hours shown by the rates Octopus bills a meter at: the
     * cheapest rate's run of time that falls wholly inside the range. Null
     * when the rates do not show one, such as for a one-rate meter, or when
     * they disagree from night to night.
     *
     * @param  array<int, array{value: mixed, validFrom: ?string, validTo: ?string}>  $rates  applicableRates nodes
     */
    public static function fromApplicableRates(array $rates, CarbonImmutable $rangeStart, CarbonImmutable $rangeEnd): ?self
    {
        $slots = collect($rates)
            ->filter(fn ($rate) => is_numeric($rate['value'] ?? null) && filled($rate['validFrom'] ?? null) && filled($rate['validTo'] ?? null))
            ->map(fn (array $rate) => [
                'value' => round((float) $rate['value'], 4),
                'from' => CarbonImmutable::parse($rate['validFrom'])->utc(),
                'to' => CarbonImmutable::parse($rate['validTo'])->utc(),
            ])
            ->sortBy(fn (array $slot) => $slot['from']->getTimestamp())
            ->values();

        if ($slots->pluck('value')->unique()->count() < 2) {
            return null;
        }

        $nightRate = $slots->min('value');
        $nights = [];

        // Join back-to-back night-rate slots into whole nights.
        foreach ($slots->where('value', $nightRate) as $slot) {
            $last = array_key_last($nights);

            if ($last !== null && $nights[$last]['to']->equalTo($slot['from'])) {
                $nights[$last]['to'] = $slot['to'];
            } else {
                $nights[] = ['from' => $slot['from'], 'to' => $slot['to']];
            }
        }

        $windows = collect($nights)
            ->filter(fn (array $night) => $night['from']->gt($rangeStart->utc()) && $night['to']->lt($rangeEnd->utc()))
            ->filter(fn (array $night) => $night['from']->diffInMinutes($night['to']) < 24 * 60)
            ->map(fn (array $night) => [$night['from']->format('H:i'), $night['to']->format('H:i')])
            ->unique(fn (array $times) => implode('-', $times))
            ->values();

        if ($windows->count() !== 1) {
            return null;
        }

        [$start, $end] = $windows->first();

        return self::fromOctopusTimes($start, $end);
    }

    /**
     * Night hours read from Octopus earlier, such as from the cache, as HH:MM
     * in GMT on the hour or half hour; null if they are not.
     */
    public static function fromOctopusTimes(string $start, string $end): ?self
    {
        if (! self::isValidTime($start) || ! self::isValidTime($end) || $start === $end) {
            return null;
        }

        return new self(self::minutes($start), self::minutes($end), self::SOURCE_OCTOPUS);
    }

    private static function isValidTime(string $time): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):(00|30)$/', $time);
    }

    public function contains(CarbonImmutable $moment): bool
    {
        $utc = $moment->utc();
        $minute = $utc->hour * 60 + $utc->minute;

        return $this->startMinute < $this->endMinute
            ? $minute >= $this->startMinute && $minute < $this->endMinute
            // A window that crosses midnight, such as 23:00 to 06:00.
            : $minute >= $this->startMinute || $minute < $this->endMinute;
    }

    public function start(): string
    {
        return self::time($this->startMinute);
    }

    public function end(): string
    {
        return self::time($this->endMinute);
    }

    /**
     * @return array{start: string, end: string, timezone: string, source: string, is_default: bool}
     */
    public function toArray(): array
    {
        return [
            'start' => $this->start(),
            'end' => $this->end(),
            'timezone' => 'GMT (an hour later on the clock during British Summer Time)',
            'source' => match ($this->source) {
                self::SOURCE_OCTOPUS => 'octopus: the times Octopus bills this meter\'s night rate',
                default => 'default: assumed, as Octopus\'s rates for this meter did not show them',
            },
            'is_default' => $this->isDefault,
        ];
    }

    private static function minutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $hour * 60 + $minute;
    }

    private static function time(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
