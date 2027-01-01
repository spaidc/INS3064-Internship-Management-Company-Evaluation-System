<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Clock;
use App\Repositories\JournalRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Journal completion metrics for an assignment (spec 5.2, BR-10, BR-16).
 *
 * Contract used by M4 when calculating final grades and checking pass conditions,
 * and by M3 when displaying timeline completion rates.
 */
final class JournalStats
{
    private JournalRepository $journals;
    private JournalCalendar $calendar;

    public function __construct(
        ?JournalRepository $journals = null,
        ?JournalCalendar $calendar = null
    ) {
        $this->journals = $journals ?? new JournalRepository();
        $this->calendar = $calendar ?? new JournalCalendar();
    }

    /**
     * Percentage (0.00-100.00) of internship weeks with a SUBMITTED or APPROVED journal.
     * journal_rate = count(SUBMITTED or APPROVED within 1..totalWeeks) / totalWeeks * 100.
     */
    public function rate(int $assignmentId): float
    {
        $context = $this->journals->findAssignmentContext($assignmentId);
        if ($context === null) {
            return 0.0;
        }

        $startDate = self::parseDate((string) $context['actual_start_date']);
        $actualEnd = $context['actual_end_date'] !== null
            ? self::parseDate((string) $context['actual_end_date'])
            : null;
        $semesterEnd = self::parseDate((string) $context['internship_end_date']);
        $endDate = $this->calendar->effectiveEndDate($actualEnd, $semesterEnd);

        if ($endDate < $startDate) {
            return 0.0;
        }

        $totalWeeks = $this->calendar->totalWeeks($startDate, $endDate);
        $counted = $this->journals->countCountedWeeks($assignmentId, $totalWeeks);

        return min(100.0, round(($counted / $totalWeeks) * 100, 2));
    }

    /**
     * True if the assignment still has a NEEDS_REVISION journal whose revision window
     * (latest feedback created_at + semesters.revision_due_days) has not expired yet.
     * While true, final grades cannot be calculated (BR-10).
     */
    public function hasRevisionInTime(int $assignmentId): bool
    {
        $context = $this->journals->findAssignmentContext($assignmentId);
        if ($context === null) {
            return false;
        }

        $revisionDueDays = max(0, (int) $context['revision_due_days']);
        $rows = $this->journals->findNeedsRevisionDeadlines($assignmentId);
        if ($rows === []) {
            return false;
        }

        $now = Clock::now();
        foreach ($rows as $row) {
            $anchorRaw = $row['latest_feedback_at'] ?? $row['updated_at'];
            if (!is_string($anchorRaw) || $anchorRaw === '') {
                continue;
            }
            $anchor = self::parseDateTime($anchorRaw);
            $deadline = $revisionDueDays === 0
                ? $anchor
                : $anchor->add(new DateInterval("P{$revisionDueDays}D"));

            if ($now <= $deadline) {
                return true;
            }
        }

        return false;
    }

    private static function parseDate(string $ymd): DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, new DateTimeZone(Clock::TIME_ZONE));
        if ($dt === false) {
            return new DateTimeImmutable($ymd, new DateTimeZone(Clock::TIME_ZONE));
        }

        return $dt;
    }

    private static function parseDateTime(string $sqlDateTime): DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $sqlDateTime, new DateTimeZone(Clock::TIME_ZONE));
        if ($dt === false) {
            return new DateTimeImmutable($sqlDateTime, new DateTimeZone(Clock::TIME_ZONE));
        }

        return $dt;
    }
}
