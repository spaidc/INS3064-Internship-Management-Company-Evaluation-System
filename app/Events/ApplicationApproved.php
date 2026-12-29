<?php

declare(strict_types=1);

namespace App\Events;

/** Raised by M2 when a student's application is approved. Notifies the student. */
final class ApplicationApproved
{
    public function __construct(
        public int $applicationId,
        public int $studentId,
        public int $positionId,
        public ?string $reviewNote = null,
    ) {
    }
}
