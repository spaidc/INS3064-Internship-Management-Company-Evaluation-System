<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\NotFoundException;
use App\Models\User;

final class AssignmentRepository
{
    /**
     * One assignment, if this user may see it (BR-12): Admin, its student, its lecturer
     * or its company supervisor.
     *
     * The row has every column of internship_assignments, plus student_id, position_id,
     * company_id and semester_id.
     *
     * STUB until M2-06: always returns the same fake assignment and never throws.
     *
     * @return array<string, int|string|null>
     * @throws NotFoundException the assignment does not exist (404)
     * @throws ForbiddenException the user has no right to it (403)
     */
    public function findForUser(User $user, int $id): array
    {
        return [
            'assignment_id' => $id,
            'application_id' => 1,
            'lecturer_id' => 2,
            'company_supervisor_id' => 3,
            'lecturer_note' => null,
            'objectives' => null,
            'actual_start_date' => '2027-01-04',
            'actual_end_date' => null,
            'status' => 'ACTIVE',
            'status_note' => null,
            'assigned_at' => '2026-12-28 08:00:00',
            'student_id' => 4,
            'position_id' => 1,
            'company_id' => 1,
            'semester_id' => 1,
        ];
    }
}
