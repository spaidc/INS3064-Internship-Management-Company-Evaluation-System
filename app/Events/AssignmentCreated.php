<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised by M2 when an internship assignment is created.
 * Notifies the student, lecturer and company supervisor.
 */
final class AssignmentCreated
{
    public function __construct(
        public int $assignmentId,
        public int $studentId,
        public int $lecturerId,
        public int $companySupervisorId,
        /** Required when the assigned lecturer differs from the student's proposal (BR-26). */
        public ?string $lecturerNote = null,
    ) {
    }
}
