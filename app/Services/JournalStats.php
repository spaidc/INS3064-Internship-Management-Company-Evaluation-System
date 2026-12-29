<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Journal completion metrics for an assignment (BR-10, BR-16).
 *
 * Used by M4 when calculating final grades and checking pass conditions.
 *
 * STUB until M3-07: returns safe placeholder values without querying the database.
 */
final class JournalStats
{
    /**
     * Percentage (0.00-100.00) of internship weeks with a SUBMITTED or APPROVED journal.
     *
     * STUB until M3-07: always returns 100.0.
     */
    public function rate(int $assignmentId): float
    {
        return 100.0;
    }

    /**
     * True if the assignment still has a NEEDS_REVISION journal whose revision window
     * (latest feedback created_at + semesters.revision_due_days) has not expired yet.
     * While true, final grades cannot be calculated (BR-10).
     *
     * STUB until M3-07: always returns false.
     */
    public function hasRevisionInTime(int $assignmentId): bool
    {
        return false;
    }
}
