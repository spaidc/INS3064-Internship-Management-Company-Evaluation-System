<?php

declare(strict_types=1);

namespace App\Repositories;

final class GradeRepository
{
    /**
     * True when a final_grades row already exists for this assignment (BR-07).
     * Once final grading has started, weekly journals and feedback are locked
     * so the captured journal_rate cannot drift.
     *
     * STUB until M4-10: always returns false.
     */
    public function exists(int $assignmentId): bool
    {
        return false;
    }
}
