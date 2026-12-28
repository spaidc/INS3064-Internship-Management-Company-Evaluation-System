<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised by M2 when an assignment is cancelled (BR-21, plan section 9 gap 3).
 * Notifies the student, lecturer and company supervisor.
 */
final class AssignmentCancelled
{
    public function __construct(
        public int $assignmentId,
        public int $studentId,
        public int $lecturerId,
        public int $companySupervisorId,
        public string $statusNote,
    ) {
    }
}
