<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\NotFoundException;
use App\Models\User;
use PDO;

final class AssignmentRepository
{
    private readonly PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /**
     * One assignment, if this user may see it (BR-12): Admin, its student, its lecturer
     * or its company supervisor.
     *
     * The row has every column of internship_assignments, plus student_id, position_id,
     * company_id and semester_id.
     *
     * @return array<string, int|string|null>
     * @throws NotFoundException the assignment does not exist (404)
     * @throws ForbiddenException the user has no right to it (403)
     */
    public function findForUser(User $user, int $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.*, a.student_id, a.position_id, p.company_id, p.semester_id
            FROM internship_assignments s
            JOIN internship_applications a ON a.application_id = s.application_id
            JOIN internship_positions p ON p.position_id = a.position_id
            WHERE s.assignment_id = ?'
        );
        $statement->execute([$id]);
        $assignment = $statement->fetch() ?: throw new NotFoundException('Không tìm thấy phân công thực tập.');

        $allowed = match ($user->role) {
            User::ADMIN => true,
            User::STUDENT => $assignment['student_id'] === $user->id,
            User::LECTURER => $assignment['lecturer_id'] === $user->id,
            User::COMPANY_SUPERVISOR => $assignment['company_supervisor_id'] === $user->id
                && $assignment['company_id'] === $user->companyId,
            default => false,
        };

        return $allowed ? $assignment : throw new ForbiddenException();
    }

    /** The status, with the row locked until the transaction ends; null if it does not exist. */
    public function lockStatus(int $id): ?string
    {
        $statement = $this->pdo->prepare(
            'SELECT status FROM internship_assignments WHERE assignment_id = ? FOR UPDATE'
        );
        $statement->execute([$id]);

        return $statement->fetchColumn() ?: null;
    }

    public function setCompleted(int $id): void
    {
        $this->pdo->prepare("UPDATE internship_assignments SET status = 'COMPLETED' WHERE assignment_id = ?")
            ->execute([$id]);
    }
}
