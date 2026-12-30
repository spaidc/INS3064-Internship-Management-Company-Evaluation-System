<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised by M2 when an assignment's supervisors/dates are updated or reopened from INCOMPLETE (BR-21).
 * Notifies the student, lecturer and company supervisor (and any replaced evaluator).
 */
final class AssignmentChanged
{
    public const CHANGE_UPDATED = 'UPDATED';
    public const CHANGE_REOPENED = 'REOPENED';

    public function __construct(
        public int $assignmentId,
        public int $studentId,
        public int $lecturerId,
        public int $companySupervisorId,
        public string $changeType = self::CHANGE_UPDATED,
        public string $changeSummary = '',
        public ?int $previousLecturerId = null,
        public ?int $previousCompanySupervisorId = null,
        public ?string $lecturerNote = null,
        public ?string $reopenReason = null,
    ) {
    }
}
