<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use PDOStatement;

/**
 * internship_applications, with the reads that submitting and approving need.
 *
 * Every read inside the submit or approve transaction uses FOR UPDATE and follows the
 * lock order student_profiles -> company_semester_quotas -> internship_positions ->
 * internship_applications (spec 5.4). The position's company and semester are read
 * without a lock before the transaction, so the quota can be locked before the position.
 */
final class ApplicationRepository
{
    private const OPEN = "('PENDING', 'APPROVED')";

    private readonly PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /**
     * Locks the student's profile until the transaction ends. First in the lock order.
     *
     * @return array{program_id: int, internship_eligible: int}|null null if the id is not a student
     */
    public function lockStudent(int $studentId): ?array
    {
        $row = $this->run(
            'SELECT program_id, internship_eligible FROM student_profiles WHERE student_id = ? FOR UPDATE',
            [$studentId]
        )->fetch();

        return $row ?: null;
    }

    /**
     * The position's company and semester, read without a lock, so that the quota is locked
     * before the position (spec 5.4). null if the position does not exist.
     *
     * @return array<string, mixed>|null
     */
    public function positionRefs(int $positionId): ?array
    {
        return $this->run(
            'SELECT company_id, semester_id FROM internship_positions WHERE position_id = ?',
            [$positionId]
        )->fetch() ?: null;
    }

    /**
     * Locks the position until the transaction ends. Lock the quota first (spec 5.4).
     *
     * @return array<string, mixed>|null
     */
    public function lockPosition(int $positionId): ?array
    {
        return $this->run('SELECT * FROM internship_positions WHERE position_id = ? FOR UPDATE', [$positionId])
            ->fetch() ?: null;
    }

    /**
     * The programs the position accepts. Read without a lock: the row is already locked and
     * these never take part in the quota count.
     *
     * @return list<int>
     */
    public function positionPrograms(int $positionId): array
    {
        return $this->run(
            'SELECT program_id FROM position_programs WHERE position_id = ? ORDER BY program_id',
            [$positionId]
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /** status, the registration window and the end date; null if the semester does not exist.
     *
     * @return array<string, mixed>|null
     */
    public function semester(int $semesterId): ?array
    {
        return $this->run(
            'SELECT status, registration_open_at, registration_close_at, internship_end_date
            FROM semesters WHERE semester_id = ?',
            [$semesterId]
        )->fetch() ?: null;
    }

    /** ACTIVE or INACTIVE; null if the company does not exist. */
    public function companyStatus(int $companyId): ?string
    {
        return $this->run('SELECT status FROM companies WHERE company_id = ?', [$companyId])->fetchColumn() ?: null;
    }

    /**
     * BR-04: does the student already have a PENDING or APPROVED application in the semester?
     * Locks the applications it reads, so lock the student's profile first (spec 5.4).
     */
    public function lockHasOpenApplication(int $studentId, int $semesterId): bool
    {
        return $this->run(
            'SELECT a.application_id FROM internship_applications a
            JOIN internship_positions p ON p.position_id = a.position_id
            WHERE a.student_id = ? AND p.semester_id = ? AND a.status IN ' . self::OPEN . ' FOR UPDATE',
            [$studentId, $semesterId]
        )->fetch() !== false;
    }

    /** BR-03: approved applications for one position, locked. Lock the position first (spec 5.4). */
    public function lockApprovedForPosition(int $positionId): int
    {
        return count($this->run(
            "SELECT application_id FROM internship_applications
            WHERE position_id = ? AND status = 'APPROVED' FOR UPDATE",
            [$positionId]
        )->fetchAll());
    }

    /**
     * BR-03: approved applications for the whole company in the semester, locked. Locks the
     * company's positions first, then their applications (spec 5.4). Lock the quota first.
     */
    public function lockApprovedForCompany(int $companyId, int $semesterId): int
    {
        $positionIds = $this->run(
            'SELECT position_id FROM internship_positions WHERE company_id = ? AND semester_id = ?
            ORDER BY position_id FOR UPDATE',
            [$companyId, $semesterId]
        )->fetchAll(PDO::FETCH_COLUMN);
        if ($positionIds === []) {
            return 0;
        }

        return count($this->run(
            "SELECT application_id FROM internship_applications WHERE status = 'APPROVED' AND position_id IN ("
                . implode(', ', array_fill(0, count($positionIds), '?')) . ') FOR UPDATE',
            $positionIds
        )->fetchAll());
    }

    /**
     * @param array<string, int|string|null> $data student_id, position_id, submitted_by, status,
     *     application_message, late_reason, applied_at, reviewed_by, reviewed_at
     */
    public function insert(array $data): int
    {
        $columns = array_keys($data);
        $this->run(
            'INSERT INTO internship_applications (' . implode(', ', $columns) . ') VALUES ('
                . implode(', ', array_fill(0, count($columns), '?')) . ')',
            array_values($data)
        );

        return (int) $this->pdo->lastInsertId();
    }

    /** One application with the names a screen needs. @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->run(self::select() . ' WHERE a.application_id = ?', [$id])->fetch() ?: null;
    }

    /**
     * One page of applications, newest first. A student only sees their own (BR-12);
     * $studentId is null for Admin.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function list(?int $studentId, ?int $semesterId, ?string $status, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $values = [];
        if ($studentId !== null) {
            $where[] = 'a.student_id = ?';
            $values[] = $studentId;
        }
        if ($semesterId !== null) {
            $where[] = 'p.semester_id = ?';
            $values[] = $semesterId;
        }
        if ($status !== null) {
            $where[] = 'a.status = ?';
            $values[] = $status;
        }
        $condition = ' WHERE ' . implode(' AND ', $where);

        return [
            'items' => $this->run(
                self::select() . $condition . ' ORDER BY a.applied_at DESC, a.application_id DESC LIMIT ? OFFSET ?',
                [...$values, $perPage, ($page - 1) * $perPage]
            )->fetchAll(),
            'total' => (int) $this->run(
                'SELECT COUNT(*) FROM internship_applications a
                JOIN internship_positions p ON p.position_id = a.position_id' . $condition,
                $values
            )->fetchColumn(),
        ];
    }

    private static function select(): string
    {
        return "SELECT a.application_id, a.student_id, sp.student_code, su.full_name AS student_name,
                a.position_id, p.title AS position_title, p.company_id, c.company_name,
                p.semester_id, s.semester_name, a.submitted_by, bu.full_name AS submitted_by_name,
                a.application_message, a.late_reason, a.proposed_lecturer_id, a.lecturer_proposal_reason,
                a.status, a.applied_at, a.reviewed_by, a.reviewed_at, a.review_note
            FROM internship_applications a
            JOIN internship_positions p ON p.position_id = a.position_id
            JOIN companies c ON c.company_id = p.company_id
            JOIN semesters s ON s.semester_id = p.semester_id
            JOIN student_profiles sp ON sp.student_id = a.student_id
            JOIN users su ON su.user_id = a.student_id
            JOIN users bu ON bu.user_id = a.submitted_by";
    }

    /** @param list<int|string|null> $values */
    private function run(string $sql, array $values): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($values as $i => $value) {
            $statement->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();

        return $statement;
    }
}
