<?php

namespace App\Energy;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriodImmutable;
use Throwable;

/**
 * A span of whole UK days, from the start of the first to the end of the last.
 */
final readonly class Period
{
    public const TIMEZONE = 'Europe/London';

    private function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    /**
     * @param  ?string  $from  first day (YYYY-MM-DD), inclusive
     * @param  ?string  $to  last day (YYYY-MM-DD), inclusive; defaults to yesterday
     *
     * @throws EnergyException
     */
    public static function ofDays(?string $from, ?string $to, int $defaultDays, int $maxDays): self
    {
        $lastDay = $to === null ? CarbonImmutable::yesterday(self::TIMEZONE) : self::day($to, 'to');
        $firstDay = $from === null ? $lastDay->subDays($defaultDays - 1) : self::day($from, 'from');

        if ($firstDay->gt($lastDay)) {
            throw new EnergyException('"from" must be on or before "to".');
        }

        if ($firstDay->diffInDays($lastDay) + 1 > $maxDays) {
            throw new EnergyException("Choose a period of at most {$maxDays} days.");
        }

        return new self($firstDay->startOfDay(), $lastDay->addDay()->startOfDay());
    }

    public static function between(CarbonImmutable $from, CarbonImmutable $to): self
    {
        return new self($from, $to);
    }

    /**
     * @throws EnergyException
     */
    private static function day(string $value, string $name): CarbonImmutable
    {
        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value, self::TIMEZONE)
                ?: throw new EnergyException("\"{$name}\" must be a date like 2026-11-01.");
        } catch (EnergyException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new EnergyException("\"{$name}\" must be a date like 2026-11-01.");
        }
    }

    public function fromUtc(): string
    {
        return $this->from->utc()->toIso8601ZuluString();
    }

    public function toUtc(): string
    {
        return $this->to->utc()->toIso8601ZuluString();
    }

    /**
     * The UK days the period covers.
     *
     * @return list<CarbonImmutable>
     */
    public function days(): array
    {
        $days = [];

        foreach (CarbonPeriodImmutable::create($this->from->setTimezone(self::TIMEZONE)->startOfDay(), '1 day', $this->to->setTimezone(self::TIMEZONE))->excludeEndDate() as $day) {
            $days[] = $day;
        }

        return $days;
    }

    /**
     * The first UK day, as YYYY-MM-DD.
     */
    public function firstDay(): string
    {
        return self::ukDate($this->from);
    }

    /**
     * The last UK day, inclusive, as YYYY-MM-DD.
     */
    public function lastDay(): string
    {
        return self::ukDate($this->to->subSecond());
    }

    /**
     * A moment as ISO 8601 in UK time, how the MCP tools show times.
     */
    public static function ukTime(CarbonImmutable $moment): string
    {
        return $moment->setTimezone(self::TIMEZONE)->toIso8601String();
    }

    /**
     * The UK day a moment falls on, as YYYY-MM-DD.
     */
    public static function ukDate(CarbonImmutable $moment): string
    {
        return $moment->setTimezone(self::TIMEZONE)->toDateString();
    }

    /**
     * @return array{from: string, to: string}
     */
    public function toArray(): array
    {
        return [
            'from' => self::ukTime($this->from),
            'to' => self::ukTime($this->to),
        ];
    }
}
