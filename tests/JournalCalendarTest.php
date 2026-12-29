<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Clock;
use App\Services\JournalCalendar;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JournalCalendarTest extends TestCase
{
    private JournalCalendar $calendar;

    protected function setUp(): void
    {
        $this->calendar = new JournalCalendar();
    }

    public function testEffectiveEndDatePrefersActualEndDate(): void
    {
        $semesterEnd = self::date('2027-03-28');
        $actualEnd = self::date('2027-03-20', '16:45:00');

        self::assertSame(
            '2027-03-28',
            $this->calendar->effectiveEndDate(null, $semesterEnd)->format('Y-m-d')
        );
        self::assertSame(
            '2027-03-20 00:00:00',
            $this->calendar->effectiveEndDate($actualEnd, $semesterEnd)->format('Y-m-d H:i:s')
        );
    }

    public function testOneDayInternshipHasOneSingleDayWeek(): void
    {
        $day = self::date('2027-01-04');

        self::assertSame(1, $this->calendar->totalWeeks($day, $day));

        $week1 = $this->calendar->weekDates($day, $day, 1);
        self::assertSame('2027-01-04', $week1['start']->format('Y-m-d'));
        self::assertSame('2027-01-04', $week1['end']->format('Y-m-d'));

        self::assertSame('2027-01-07', $this->calendar->dueDate($day, $day, 1)->format('Y-m-d'));
        self::assertSame('2027-01-14', $this->calendar->finalDate($day, $day, 1)->format('Y-m-d'));
        self::assertSame('2027-01-14', $this->calendar->closingDate($day)->format('Y-m-d'));
    }

    public function testExactSevenDayInternshipHasOneFullWeek(): void
    {
        $start = self::date('2027-01-04');
        $end = self::date('2027-01-10');

        self::assertSame(1, $this->calendar->totalWeeks($start, $end));

        $week1 = $this->calendar->weekDates($start, $end, 1);
        self::assertSame('2027-01-04', $week1['start']->format('Y-m-d'));
        self::assertSame('2027-01-10', $week1['end']->format('Y-m-d'));

        self::assertSame('2027-01-13', $this->calendar->dueDate($start, $end, 1)->format('Y-m-d'));
        self::assertSame('2027-01-20', $this->calendar->finalDate($start, $end, 1)->format('Y-m-d'));
        self::assertSame('2027-01-20', $this->calendar->closingDate($end)->format('Y-m-d'));
    }

    public function testEightDayInternshipHasOneDayShortLastWeek(): void
    {
        $start = self::date('2027-01-04');
        $end = self::date('2027-01-11');

        self::assertSame(2, $this->calendar->totalWeeks($start, $end));

        $week1 = $this->calendar->weekDates($start, $end, 1);
        self::assertSame('2027-01-04', $week1['start']->format('Y-m-d'));
        self::assertSame('2027-01-10', $week1['end']->format('Y-m-d'));

        $week2 = $this->calendar->weekDates($start, $end, 2);
        self::assertSame('2027-01-11', $week2['start']->format('Y-m-d'));
        self::assertSame('2027-01-11', $week2['end']->format('Y-m-d'));

        self::assertSame('2027-01-14', $this->calendar->dueDate($start, $end, 2)->format('Y-m-d'));
        self::assertSame('2027-01-21', $this->calendar->finalDate($start, $end, 2)->format('Y-m-d'));
        self::assertSame(
            $this->calendar->closingDate($end)->format('Y-m-d'),
            $this->calendar->finalDate($start, $end, 2)->format('Y-m-d')
        );
    }

    public function testShortLastWeekOfThreeDaysCapsAtEndDate(): void
    {
        $start = self::date('2027-01-04');
        $end = self::date('2027-01-20'); // 17 inclusive days = 2 full weeks + 3-day week 3

        self::assertSame(3, $this->calendar->totalWeeks($start, $end));

        $week2 = $this->calendar->weekDates($start, $end, 2);
        self::assertSame('2027-01-11', $week2['start']->format('Y-m-d'));
        self::assertSame('2027-01-17', $week2['end']->format('Y-m-d'));

        $week3 = $this->calendar->weekDates($start, $end, 3);
        self::assertSame('2027-01-18', $week3['start']->format('Y-m-d'));
        self::assertSame('2027-01-20', $week3['end']->format('Y-m-d'));

        self::assertSame('2027-01-23', $this->calendar->dueDate($start, $end, 3)->format('Y-m-d'));
        self::assertSame('2027-01-30', $this->calendar->finalDate($start, $end, 3)->format('Y-m-d'));
        self::assertSame('2027-01-30', $this->calendar->closingDate($end)->format('Y-m-d'));
    }

    public function testTwelveWeekFullInternshipMatchesSpecDefaults(): void
    {
        $start = self::date('2027-01-04');
        $end = self::date('2027-03-28'); // 84 inclusive days = exactly 12 weeks

        self::assertSame(12, $this->calendar->totalWeeks($start, $end));

        $week12 = $this->calendar->weekDates($start, $end, 12);
        self::assertSame('2027-03-22', $week12['start']->format('Y-m-d'));
        self::assertSame('2027-03-28', $week12['end']->format('Y-m-d'));

        self::assertSame('2027-03-31', $this->calendar->dueDate($start, $end, 12)->format('Y-m-d'));
        self::assertSame('2027-04-07', $this->calendar->finalDate($start, $end, 12)->format('Y-m-d'));
        self::assertSame('2027-04-07', $this->calendar->closingDate($end)->format('Y-m-d'));
    }

    public function testLeapYearBoundaryCalculatesExactDates(): void
    {
        $start = self::date('2028-02-25');
        $end = self::date('2028-03-05'); // 10 inclusive days (includes Feb 29)

        self::assertSame(2, $this->calendar->totalWeeks($start, $end));

        $week1 = $this->calendar->weekDates($start, $end, 1);
        self::assertSame('2028-02-25', $week1['start']->format('Y-m-d'));
        self::assertSame('2028-03-02', $week1['end']->format('Y-m-d'));

        $week2 = $this->calendar->weekDates($start, $end, 2);
        self::assertSame('2028-03-03', $week2['start']->format('Y-m-d'));
        self::assertSame('2028-03-05', $week2['end']->format('Y-m-d'));
    }

    public function testCustomAndZeroGraceAndLateDays(): void
    {
        $start = self::date('2027-01-04');
        $end = self::date('2027-01-10');

        self::assertSame('2027-01-10', $this->calendar->dueDate($start, $end, 1, 0)->format('Y-m-d'));
        self::assertSame('2027-01-10', $this->calendar->finalDate($start, $end, 1, 0, 0)->format('Y-m-d'));
        self::assertSame('2027-01-10', $this->calendar->closingDate($end, 0, 0)->format('Y-m-d'));

        self::assertSame('2027-01-15', $this->calendar->dueDate($start, $end, 1, 5)->format('Y-m-d'));
        self::assertSame('2027-01-25', $this->calendar->finalDate($start, $end, 1, 5, 10)->format('Y-m-d'));
        self::assertSame('2027-01-25', $this->calendar->closingDate($end, 5, 10)->format('Y-m-d'));
    }

    public function testTimeOfDayComponentsDoNotSkewDayCount(): void
    {
        // 2 hours apart across midnight still represents 2 calendar days (1 week).
        $start = self::date('2027-01-04', '23:00:00');
        $end = self::date('2027-01-11', '01:00:00'); // 8 calendar days = 2 weeks

        self::assertSame(2, $this->calendar->totalWeeks($start, $end));
        $week2 = $this->calendar->weekDates($start, $end, 2);
        self::assertSame('2027-01-11 00:00:00', $week2['start']->format('Y-m-d H:i:s'));
        self::assertSame('2027-01-11 00:00:00', $week2['end']->format('Y-m-d H:i:s'));
    }

    public function testReversedDatesAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calendar->totalWeeks(self::date('2027-01-10'), self::date('2027-01-09'));
    }

    #[DataProvider('outOfRangeWeeks')]
    public function testWeekNumberOutOfRangeIsRefused(int $weekNumber): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calendar->weekDates(self::date('2027-01-04'), self::date('2027-01-17'), $weekNumber);
    }

    /** @return list<array{int}> */
    public static function outOfRangeWeeks(): array
    {
        return [[0], [-1], [3]];
    }

    public function testNegativeGraceDaysAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calendar->dueDate(self::date('2027-01-04'), self::date('2027-01-10'), 1, -1);
    }

    public function testNegativeLateDaysAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calendar->closingDate(self::date('2027-01-10'), 3, -1);
    }

    private static function date(string $ymd, string $hms = '00:00:00'): DateTimeImmutable
    {
        return new DateTimeImmutable("{$ymd} {$hms}", new DateTimeZone(Clock::TIME_ZONE));
    }
}
