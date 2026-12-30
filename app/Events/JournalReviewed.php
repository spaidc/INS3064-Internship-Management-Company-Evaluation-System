<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised by M3 when a lecturer reviews a weekly journal (APPROVED or NEEDS_REVISION).
 * Notifies the student.
 */
final class JournalReviewed
{
    public const DECISION_APPROVED = 'APPROVED';
    public const DECISION_NEEDS_REVISION = 'NEEDS_REVISION';

    public function __construct(
        public int $journalId,
        public int $assignmentId,
        public int $studentId,
        public int $weekNumber,
        public int $reviewerId,
        /** One of APPROVED, NEEDS_REVISION (spec 5.3). */
        public string $decision,
        public string $feedbackText = '',
    ) {
    }
}
