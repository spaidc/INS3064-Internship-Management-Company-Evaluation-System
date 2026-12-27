<?php

declare(strict_types=1);

namespace App\Services;

final class AssignmentService
{
    /**
     * Changes the assignment from ACTIVE to COMPLETED when its grade is published.
     * Call it inside the publishing transaction.
     *
     * STUB until M2-06: changes nothing.
     */
    public function complete(int $assignmentId): void
    {
    }
}
