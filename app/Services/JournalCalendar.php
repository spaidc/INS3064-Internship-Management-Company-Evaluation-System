<?php

declare(strict_types=1);

namespace App\Services;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Weekly journal schedule calculations from spec section 5.2.
 *
 * Used by M2 (assignment end-date limit, gap 2), M3 (journals and compliance),
 * and M4 (closing date check before grade calculation, BR-10).
 *
 * All returned dates are normalized to 00:00:00 in the input's time zone.
 */
final class JournalCalendar
{
    /**
     * Effective internship end date: actual_end_date if set, otherwise the
     * semester's internship_end_date.
     */
    public function effectiveEndDate(
        ?DateTimeImmutable $actualEndDate,
        DateTimeImmutable $semesterEndDate,
    ): DateTimeImmutable {
        return self::startOfDay($actualEndDate ?? $semesterEndDate);
    }

    /**
     * Total number of weeks: ceil(inclusive internship days / 7).
     *
     * @throws InvalidArgumentException when $endDate is before $startDate
     */
    public function totalWeeks(DateTimeImmutable $startDate, DateTimeImmutable $endDate): int
    {
        [$start, $end] = self::normalizeRange($startDate, $endDate);
        $inclusiveDays = ((int) $start->diff($end)->days) + 1;

        return intdiv($inclusiveDays + 6, 7);
    }

    /**
     * Inclusive start and end dates of 1-based week $weekNumber.
     * Week N runs from start + 7*(N-1) through start + 7*N - 1; the last week
     * ends on $endDate even when it is shorter than 7 days.
     *
     * @return array{start: DateTimeImmutable, end: DateTimeImmutable}
     * @throws InvalidArgumentException when dates are reversed or $weekNumber is out of range
     */
    public function weekDates(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        int $weekNumber,
    ): array {
        [$start, $end] = self::normalizeRange($startDate, $endDate);
        $total = $this->totalWeeks($start, $end);
        if ($weekNumber < 1 || $weekNumber > $total) {
            throw new InvalidArgumentException(
                "Week number {$weekNumber} is outside 1..{$total}."
            );
        }

        $weekStart = self::addDays($start, 7 * ($weekNumber - 1));
        $nominalEnd = self::addDays($start, (7 * $weekNumber) - 1);
        $weekEnd = $nominalEnd > $end ? $end : $nominalEnd;

        return [
            'start' => $weekStart,
            'end' => $weekEnd,
        ];
    }

    /**
     * On-time submission deadline: week end date + $graceDays (default 3).
     *
     * @throws InvalidArgumentException when dates are reversed, $weekNumber is out of range, or $graceDays < 0
     */
    public function dueDate(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        int $weekNumber,
        int $graceDays = 3,
    ): DateTimeImmutable {
        self::assertNonNegative($graceDays, 'graceDays');
        $week = $this->weekDates($startDate, $endDate, $weekNumber);

        return self::addDays($week['end'], $graceDays);
    }

    /**
     * Final deadline for late submissions: dueDate + $lateDays (default 7).
     * After this date a week with no submission is permanently missing.
     *
     * @throws InvalidArgumentException when dates are reversed, $weekNumber is out of range, or day counts < 0
     */
    public function finalDate(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        int $weekNumber,
        int $graceDays = 3,
        int $lateDays = 7,
    ): DateTimeImmutable {
        self::assertNonNegative($lateDays, 'lateDays');
        $due = $this->dueDate($startDate, $endDate, $weekNumber, $graceDays);

        return self::addDays($due, $lateDays);
    }

    /**
     * Journal closing date for the whole internship: $endDate + $graceDays + $lateDays
     * (default 10 days after the internship ends). Grades cannot be calculated earlier (BR-10).
     *
     * @throws InvalidArgumentException when $graceDays < 0 or $lateDays < 0
     */
    public function closingDate(
        DateTimeImmutable $endDate,
        int $graceDays = 3,
        int $lateDays = 7,
    ): DateTimeImmutable {
        self::assertNonNegative($graceDays, 'graceDays');
        self::assertNonNegative($lateDays, 'lateDays');

        return self::addDays(self::startOfDay($endDate), $graceDays + $lateDays);
    }

    /**
     * @return array{DateTimeImmutable, DateTimeImmutable}
     */
    private static function normalizeRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate): array
    {
        $start = self::startOfDay($startDate);
        $end = self::startOfDay($endDate);
        if ($end < $start) {
            throw new InvalidArgumentException(
                sprintf(
                    'End date (%s) cannot be before start date (%s).',
                    $end->format('Y-m-d'),
                    $start->format('Y-m-d')
                )
            );
        }

        return [$start, $end];
    }

    private static function startOfDay(DateTimeImmutable $date): DateTimeImmutable
    {
        return $date->setTime(0, 0, 0);
    }

    private static function addDays(DateTimeImmutable $date, int $days): DateTimeImmutable
    {
        if ($days === 0) {
            return $date;
        }

        return $date->add(new DateInterval("P{$days}D"));
    }

    private static function assertNonNegative(int $value, string $name): void
    {
        if ($value < 0) {
            throw new InvalidArgumentException("{$name} cannot be negative.");
        }
    }
}
