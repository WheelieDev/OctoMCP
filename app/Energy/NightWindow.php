<?php

namespace App\Energy;

use Carbon\CarbonImmutable;

/**
 * The hours an Economy 7 (or other two-rate) meter charges the night rate.
 *
 * Octopus publishes the day and night prices but not these hours, which are
 * set by the meter and are kept in GMT all year, so in summer they run an
 * hour later on the clock. Times are minutes past midnight GMT.
 */
final readonly class NightWindow
{
    public const DEFAULT_START = '00:30';

    public const DEFAULT_END = '07:30';

    private function __construct(
        public int $startMinute,
        public int $endMinute,
        public bool $isDefault,
    ) {}

    public static function default(): self
    {
        return new self(self::minutes(self::DEFAULT_START), self::minutes(self::DEFAULT_END), true);
    }

    /**
     * @throws EnergyException
     */
    public static function fromTimes(?string $start, ?string $end): self
    {
        if ($start === null && $end === null) {
            return self::default();
        }

        if ($start === null || $end === null) {
            throw new EnergyException('Give both the start and end of the night hours.');
        }

        if (! self::isValidTime($start) || ! self::isValidTime($end)) {
            throw new EnergyException('Night hours must be times on the hour or half hour, like 00:30.');
        }

        if ($start === $end) {
            throw new EnergyException('The night hours must not start and end at the same time.');
        }

        return new self(self::minutes($start), self::minutes($end), false);
    }

    public static function isValidTime(string $time): bool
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
     * @return array{start: string, end: string, timezone: string, is_default: bool}
     */
    public function toArray(): array
    {
        return [
            'start' => $this->start(),
            'end' => $this->end(),
            'timezone' => 'GMT (an hour later on the clock during British Summer Time)',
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
