<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised by M4 when a student's final grade is published (FR-31).
 * Notifies the student.
 */
final class GradePublished
{
    public const PASS_PASSED = 'PASSED';
    public const PASS_FAILED = 'FAILED';

    public function __construct(
        public int $finalGradeId,
        public int $assignmentId,
        public int $studentId,
        /** Final score shown to the student: adjusted_score ?? calculated_score. */
        public float $finalScore,
        /** One of PASSED, FAILED (spec 5.3). */
        public string $passStatus,
        public float $journalRate,
    ) {
    }
}
