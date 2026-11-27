<?php

namespace Tests\Unit\Energy;

use App\Energy\EnergyException;
use App\Energy\NightWindow;
use App\Energy\Period;
use App\Energy\RateSchedule;
use App\Enums\Fuel;
use App\Octopus\TariffCode;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EnergyBuildingBlocksTest extends TestCase
{
    public function test_tariff_codes_split_into_fuel_rates_product_and_region(): void
    {
        $tariff = TariffCode::parse('E-1R-OE-FIX-12M-25-11-08-H');

        $this->assertSame(Fuel::Electricity, $tariff->fuel);
        $this->assertSame('OE-FIX-12M-25-11-08', $tariff->productCode);
        $this->assertSame('H', $tariff->region);
        $this->assertFalse($tariff->isMultiRate());

        $this->assertTrue(TariffCode::parse('E-2R-VAR-22-11-01-H')->isMultiRate());
        $this->assertSame(Fuel::Gas, TariffCode::parse('G-1R-VAR-22-11-01-A')->fuel);
    }

    public function test_unrecognised_tariff_codes_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TariffCode::parse('NOT-A-TARIFF');
    }

    public function test_rate_schedules_find_the_price_in_force(): void
    {
        $rates = RateSchedule::fromOctopus([
            ['value_inc_vat' => 30, 'valid_from' => '2026-11-25T05:30:00Z', 'valid_to' => null, 'payment_method' => null],
            ['value_inc_vat' => 5, 'valid_from' => '2026-11-25T00:30:00Z', 'valid_to' => '2026-11-25T05:30:00Z', 'payment_method' => null],
            ['value_inc_vat' => 99, 'valid_from' => '2026-11-25T00:30:00Z', 'valid_to' => '2026-11-25T05:30:00Z', 'payment_method' => 'NON_DIRECT_DEBIT'],
        ]);

        $this->assertNull($rates->valueAt(CarbonImmutable::parse('2026-11-25T00:00:00Z')));
        $this->assertSame(5.0, $rates->valueAt(CarbonImmutable::parse('2026-11-25T00:30:00Z')));
        $this->assertSame(5.0, $rates->valueAt(CarbonImmutable::parse('2026-11-25T05:29:59Z')));
        $this->assertSame(30.0, $rates->valueAt(CarbonImmutable::parse('2026-11-25T05:30:00Z')));
        $this->assertSame(30.0, $rates->valueAt(CarbonImmutable::parse('2027-06-01T00:00:00Z')));
    }

    public function test_before_a_tariff_launched_its_typical_price_for_the_time_of_day_is_used(): void
    {
        // Launched on 27 November: 5p from 00:30 to 05:30, 30p otherwise.
        $rates = RateSchedule::fromOctopus([
            ['value_inc_vat' => 30, 'valid_from' => '2026-11-27T12:00:00Z', 'valid_to' => '2026-11-28T00:30:00Z'],
            ['value_inc_vat' => 5, 'valid_from' => '2026-11-28T00:30:00Z', 'valid_to' => '2026-11-28T05:30:00Z'],
            ['value_inc_vat' => 30, 'valid_from' => '2026-11-28T05:30:00Z', 'valid_to' => null],
        ]);

        $estimated = false;
        $this->assertSame(5.0, $rates->valueAtOrTypical(CarbonImmutable::parse('2026-11-20T02:00:00Z'), $estimated));
        $this->assertTrue($estimated);
        $this->assertSame(30.0, $rates->valueAtOrTypical(CarbonImmutable::parse('2026-11-20T09:00:00Z')));

        $estimated = false;
        $this->assertSame(30.0, $rates->valueAtOrTypical(CarbonImmutable::parse('2026-11-28T10:00:00Z'), $estimated));
        $this->assertFalse($estimated);
    }

    public function test_periods_cover_whole_uk_days(): void
    {
        $period = Period::ofDays('2026-03-29', '2026-03-29', defaultDays: 7, maxDays: 31);

        // The clocks go forward on 29 March, so that UK day is 23 hours long.
        $this->assertSame('2026-03-29T00:00:00Z', $period->fromUtc());
        $this->assertSame('2026-03-29T23:00:00Z', $period->toUtc());
        $this->assertCount(1, $period->days());
    }

    public function test_periods_name_their_first_and_last_uk_days_across_a_clock_change(): void
    {
        $period = Period::ofDays('2026-10-24', '2026-10-26', defaultDays: 1, maxDays: 7);

        $this->assertSame('2026-10-24', $period->firstDay());
        $this->assertSame('2026-10-26', $period->lastDay());
        $this->assertSame('2026-10-26', Period::ukDate(CarbonImmutable::parse('2026-10-26T23:30:00Z')));
        $this->assertSame('2026-07-02', Period::ukDate(CarbonImmutable::parse('2026-07-01T23:30:00Z')));
        $this->assertSame('2026-07-02T00:30:00+01:00', Period::ukTime(CarbonImmutable::parse('2026-07-01T23:30:00Z')));
    }

    public function test_periods_reject_bad_input(): void
    {
        foreach ([['2026-11-10', '2026-11-01'], ['yesterday', null], ['2026-01-01', '2026-12-31']] as [$from, $to]) {
            try {
                Period::ofDays($from, $to, defaultDays: 7, maxDays: 93);
                $this->fail("Expected [{$from}] to [{$to}] to be rejected.");
            } catch (EnergyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_night_hours_are_kept_in_gmt_all_year(): void
    {
        $window = NightWindow::default();

        // Winter: the clock shows GMT.
        $this->assertTrue($window->contains(CarbonImmutable::parse('2026-01-15 00:30', 'Europe/London')));
        $this->assertFalse($window->contains(CarbonImmutable::parse('2026-01-15 07:30', 'Europe/London')));

        // Summer: the same hours are 01:30 to 08:30 on the clock.
        $this->assertFalse($window->contains(CarbonImmutable::parse('2026-07-15 00:30', 'Europe/London')));
        $this->assertTrue($window->contains(CarbonImmutable::parse('2026-07-15 01:30', 'Europe/London')));
        $this->assertTrue($window->contains(CarbonImmutable::parse('2026-07-15 08:00', 'Europe/London')));
        $this->assertFalse($window->contains(CarbonImmutable::parse('2026-07-15 08:30', 'Europe/London')));
    }

    public function test_night_hours_can_cross_midnight(): void
    {
        $window = NightWindow::fromOctopusTimes('23:00', '06:00');

        $this->assertTrue($window->contains(CarbonImmutable::parse('2026-01-15T23:30:00Z')));
        $this->assertTrue($window->contains(CarbonImmutable::parse('2026-01-15T05:30:00Z')));
        $this->assertFalse($window->contains(CarbonImmutable::parse('2026-01-15T06:00:00Z')));
        $this->assertFalse($window->contains(CarbonImmutable::parse('2026-01-15T22:30:00Z')));
    }

    /**
     * @param  list<array{0: string, 1: string, 2: float}>  $slots  from, to, pence
     * @return list<array{value: string, validFrom: string, validTo: string}>
     */
    private static function billedRates(array $slots): array
    {
        return array_map(fn (array $slot) => ['value' => (string) $slot[2], 'validFrom' => $slot[0], 'validTo' => $slot[1]], $slots);
    }

    public function test_night_hours_are_read_from_the_rates_octopus_bills(): void
    {
        $window = NightWindow::fromApplicableRates(self::billedRates([
            ['2026-11-25T00:00:00Z', '2026-11-25T00:30:00Z', 25.1],
            ['2026-11-25T00:30:00Z', '2026-11-25T07:30:00Z', 12.4],
            ['2026-11-25T07:30:00Z', '2026-11-26T00:30:00Z', 25.1],
            ['2026-11-26T00:30:00Z', '2026-11-26T07:30:00Z', 12.4],
            ['2026-11-26T07:30:00Z', '2026-11-27T00:00:00Z', 25.1],
        ]), CarbonImmutable::parse('2026-11-25T00:00:00Z'), CarbonImmutable::parse('2026-11-27T00:00:00Z'));

        $this->assertSame('00:30', $window->start());
        $this->assertSame('07:30', $window->end());
        $this->assertSame(NightWindow::SOURCE_OCTOPUS, $window->source);
        $this->assertFalse($window->isDefault);
    }

    public function test_night_hours_that_cross_midnight_are_joined_up_and_clipped_nights_ignored(): void
    {
        // Half-hourly slots, as Octopus may also give them: night from 23:00 to 06:00.
        $slots = [];
        $start = CarbonImmutable::parse('2026-11-25T00:00:00Z');

        for ($i = 0; $i < 96; $i++) {
            $from = $start->addMinutes(30 * $i);
            $minute = $from->hour * 60 + $from->minute;
            $slots[] = [$from->toIso8601ZuluString(), $from->addMinutes(30)->toIso8601ZuluString(), $minute >= 23 * 60 || $minute < 6 * 60 ? 9.5 : 28];
        }

        $window = NightWindow::fromApplicableRates(self::billedRates($slots), $start, $start->addDays(2));

        $this->assertSame('23:00', $window->start());
        $this->assertSame('06:00', $window->end());
    }

    public function test_rates_that_do_not_show_one_night_window_give_none(): void
    {
        $from = CarbonImmutable::parse('2026-11-25T00:00:00Z');
        $to = $from->addDays(2);

        // One rate all day.
        $this->assertNull(NightWindow::fromApplicableRates(self::billedRates([['2026-11-25T00:00:00Z', '2026-11-27T00:00:00Z', 21.8]]), $from, $to));

        // Only a night cut off by the range.
        $this->assertNull(NightWindow::fromApplicableRates(self::billedRates([
            ['2026-11-25T00:00:00Z', '2026-11-25T07:00:00Z', 10],
            ['2026-11-25T07:00:00Z', '2026-11-27T00:00:00Z', 30],
        ]), $from, $to));

        // Nights that disagree.
        $this->assertNull(NightWindow::fromApplicableRates(self::billedRates([
            ['2026-11-25T00:00:00Z', '2026-11-25T00:30:00Z', 30],
            ['2026-11-25T00:30:00Z', '2026-11-25T07:30:00Z', 10],
            ['2026-11-25T07:30:00Z', '2026-11-26T01:00:00Z', 30],
            ['2026-11-26T01:00:00Z', '2026-11-26T08:00:00Z', 10],
            ['2026-11-26T08:00:00Z', '2026-11-27T00:00:00Z', 30],
        ]), $from, $to));

        // Switch times off the half hour.
        $this->assertNull(NightWindow::fromApplicableRates(self::billedRates([
            ['2026-11-25T00:00:00Z', '2026-11-25T00:15:00Z', 30],
            ['2026-11-25T00:15:00Z', '2026-11-25T07:15:00Z', 10],
            ['2026-11-25T07:15:00Z', '2026-11-27T00:00:00Z', 30],
        ]), $from, $to));
    }
}
