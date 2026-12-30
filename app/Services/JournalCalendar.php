<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

/**
 * Weekly journal schedule calculations from spec section 5.2.
 *
 * Used by M2 (assignment end-date limit, gap 2), M3 (journals and compliance),
 * and M4 (closing date check before grade calculation, BR-10).
 *
 * STUB until M3-04: returns placeholder values with the final method signatures.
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
        return $actualEndDate ?? $semesterEndDate;
    }

    /**
     * Total number of weeks: ceil(inclusive internship days / 7).
     *
     * STUB until M3-04: always returns 1.
     */
    public function totalWeeks(DateTimeImmutable $startDate, DateTimeImmutable $endDate): int
    {
        return 1;
    }

    /**
     * Inclusive start and end dates of 1-based week $weekNumber.
     * The last week ends on $endDate even when it is shorter than 7 days.
     *
     * STUB until M3-04: returns [$startDate, $endDate].
     *
     * @return array{start: DateTimeImmutable, end: DateTimeImmutable}
     */
    public function weekDates(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        int $weekNumber,
    ): array {
        return [
            'start' => $startDate,
            'end' => $endDate,
        ];
    }

    /**
     * On-time submission deadline: week end date + $graceDays (default 3).
     *
     * STUB until M3-04: returns $endDate.
     */
    public function dueDate(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        int $weekNumber,
        int $graceDays = 3,
    ): DateTimeImmutable {
        return $endDate;
    }

    /**
     * Final deadline for late submissions: dueDate + $lateDays (default 7).
     * After this date a week with no submission is permanently missing.
     *
     * STUB until M3-04: returns $endDate.
     */
    public function finalDate(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        int $weekNumber,
        int $graceDays = 3,
        int $lateDays = 7,
    ): DateTimeImmutable {
        return $endDate;
    }

    /**
     * Journal closing date for the whole internship: $endDate + $graceDays + $lateDays
     * (default 10 days after the internship ends). Grades cannot be calculated earlier (BR-10).
     *
     * STUB until M3-04: returns $endDate.
     */
    public function closingDate(
        DateTimeImmutable $endDate,
        int $graceDays = 3,
        int $lateDays = 7,
    ): DateTimeImmutable {
        return $endDate;
    }
}
