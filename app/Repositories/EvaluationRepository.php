<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\User;
use InvalidArgumentException;
use PDO;
use PDOStatement;

/** Data access for company_evaluations and lecturer_evaluations (FR-21, FR-22, FR-23, BR-08). */
final class EvaluationRepository
{
    /** Strict allowlist mapping logical side to table name. */
    private const TABLES = [
        'company' => 'company_evaluations',
        'lecturer' => 'lecturer_evaluations',
    ];

    /** Maps logical side to evaluator foreign-key column on internship_assignments. */
    private const EVALUATOR_COLUMNS = [
        'company' => 'company_supervisor_id',
        'lecturer' => 'lecturer_id',
    ];

    private const INT_FIELDS = [
        'assignment_id',
        'student_id',
        'position_id',
        'company_id',
        'semester_id',
        'assigned_evaluator_id',
        'evaluation_id',
        'evaluator_id',
    ];

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->pdo();
    }

    /**
     * Searches assignments and their matching evaluation (if any) for one side.
     *
     * @param array{q?: ?string, semester_id?: ?int, status?: ?string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $side, User $user, array $filters, int $page, int $perPage): array
    {
        $table = self::table($side);
        $evaluatorCol = self::evaluatorColumn($side);
        $from = self::fromClause($table, $evaluatorCol);

        $where = ["(a.status <> 'CANCELLED' OR e.evaluation_id IS NOT NULL)"];
        $values = [];

        if ($user->role === User::COMPANY_SUPERVISOR && $side === 'company') {
            $where[] = 'a.company_supervisor_id = ? AND p.company_id = ?';
            $values[] = $user->id;
            $values[] = (int) $user->companyId;
        } elseif ($user->role === User::LECTURER && $side === 'lecturer') {
            $where[] = 'a.lecturer_id = ?';
            $values[] = $user->id;
        }

        if (($filters['q'] ?? null) !== null) {
            $like = '%' . addcslashes($filters['q'], '\\%_') . '%';
            $where[] = '(su.full_name LIKE ? OR sp.student_code LIKE ? OR c.company_name LIKE ? OR p.title LIKE ?)';
            array_push($values, $like, $like, $like, $like);
        }

        if (($filters['semester_id'] ?? null) !== null) {
            $where[] = 'p.semester_id = ?';
            $values[] = $filters['semester_id'];
        }

        if (($filters['status'] ?? null) !== null) {
            if ($filters['status'] === 'NOT_STARTED') {
                $where[] = 'e.evaluation_id IS NULL';
            } else {
                $where[] = 'e.status = ?';
                $values[] = $filters['status'];
            }
        }

        $condition = $from . ' WHERE ' . implode(' AND ', $where);
        $total = (int) $this->run("SELECT COUNT(*)$condition", $values)->fetchColumn();

        $rows = $this->run(
            self::selectColumns() . $condition
            . " ORDER BY CASE WHEN e.evaluation_id IS NULL THEN 0 WHEN e.status = 'DRAFT' THEN 1 ELSE 2 END,"
            . ' s.internship_start_date DESC, sp.student_code ASC, a.assignment_id ASC'
            . ' LIMIT ? OFFSET ?',
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return [
            'items' => array_map([self::class, 'castRow'], $rows),
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public function find(string $side, int $evaluationId): ?array
    {
        $table = self::table($side);
        $evaluatorCol = self::evaluatorColumn($side);

        $row = $this->run(
            self::selectColumns() . self::fromClause($table, $evaluatorCol) . ' WHERE e.evaluation_id = ?',
            [$evaluationId]
        )->fetch();

        return $row !== false ? self::castRow($row) : null;
    }

    /**
     * Locks one evaluation row until the transaction ends.
     *
     * @return array<string, mixed>|null
     */
    public function lock(string $side, int $evaluationId): ?array
    {
        $table = self::table($side);
        $row = $this->run("SELECT * FROM $table WHERE evaluation_id = ? FOR UPDATE", [$evaluationId])->fetch();

        return $row !== false ? self::castRow($row) : null;
    }

    public function insert(
        string $side,
        int $assignmentId,
        int $evaluatorId,
        ?string $score,
        ?string $comment,
        string $updatedAt
    ): int {
        $table = self::table($side);
        $this->run(
            "INSERT INTO $table (assignment_id, evaluator_id, score, comment, status, submitted_at, updated_at)
             VALUES (?, ?, ?, ?, 'DRAFT', NULL, ?)",
            [$assignmentId, $evaluatorId, $score, $comment, $updatedAt]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function updateDraft(
        string $side,
        int $evaluationId,
        ?string $score,
        ?string $comment,
        string $updatedAt
    ): void {
        $table = self::table($side);
        $this->run(
            "UPDATE $table SET score = ?, comment = ?, updated_at = ? WHERE evaluation_id = ?",
            [$score, $comment, $updatedAt, $evaluationId]
        );
    }

    public function markSubmitted(
        string $side,
        int $evaluationId,
        string $score,
        ?string $comment,
        string $submittedAt
    ): void {
        $table = self::table($side);
        $this->run(
            "UPDATE $table SET score = ?, comment = ?, status = 'SUBMITTED', submitted_at = ?, updated_at = ?
             WHERE evaluation_id = ?",
            [$score, $comment, $submittedAt, $submittedAt, $evaluationId]
        );
    }

    public function delete(string $side, int $evaluationId): void
    {
        $table = self::table($side);
        $this->run("DELETE FROM $table WHERE evaluation_id = ?", [$evaluationId]);
    }

    public function reopen(string $side, int $evaluationId, string $updatedAt): void
    {
        $table = self::table($side);
        $this->run(
            "UPDATE $table SET status = 'DRAFT', submitted_at = NULL, updated_at = ? WHERE evaluation_id = ?",
            [$updatedAt, $evaluationId]
        );
    }

    public function deleteDraftForAssignment(string $side, int $assignmentId): int
    {
        $table = self::table($side);
        $stmt = $this->run(
            "DELETE FROM $table WHERE assignment_id = ? AND status = 'DRAFT'",
            [$assignmentId]
        );

        return $stmt->rowCount();
    }

    /** @return array{final_grade_id: int, published_at: ?string}|null */
    public function lockFinalGrade(int $assignmentId): ?array
    {
        $row = $this->run(
            'SELECT final_grade_id, published_at FROM final_grades WHERE assignment_id = ? FOR UPDATE',
            [$assignmentId]
        )->fetch();
        if ($row === false) {
            return null;
        }

        return [
            'final_grade_id' => (int) $row['final_grade_id'],
            'published_at' => $row['published_at'],
        ];
    }

    public function deleteFinalGrade(int $finalGradeId): void
    {
        $this->run('DELETE FROM final_grades WHERE final_grade_id = ?', [$finalGradeId]);
    }

    private static function table(string $side): string
    {
        return self::TABLES[$side] ?? throw new InvalidArgumentException("Invalid evaluation side: $side");
    }

    private static function evaluatorColumn(string $side): string
    {
        return self::EVALUATOR_COLUMNS[$side] ?? throw new InvalidArgumentException("Invalid evaluation side: $side");
    }

    private static function selectColumns(): string
    {
        return "SELECT a.assignment_id,
                       a.status AS assignment_status,
                       a.actual_start_date,
                       COALESCE(a.actual_end_date, s.internship_end_date) AS effective_end_date,
                       ap.student_id,
                       sp.student_code,
                       su.full_name AS student_name,
                       prog.program_code,
                       p.position_id,
                       p.title AS position_title,
                       c.company_id,
                       c.company_name,
                       s.semester_id,
                       s.semester_name,
                       s.status AS semester_status,
                       ev.user_id AS assigned_evaluator_id,
                       ev.full_name AS assigned_evaluator_name,
                       e.evaluation_id,
                       e.evaluator_id,
                       e.score,
                       e.comment,
                       COALESCE(e.status, 'NOT_STARTED') AS evaluation_status,
                       e.submitted_at,
                       e.updated_at";
    }

    private static function fromClause(string $table, string $evaluatorCol): string
    {
        return " FROM internship_assignments a
                 JOIN internship_applications ap ON ap.application_id = a.application_id
                 JOIN internship_positions p ON p.position_id = ap.position_id
                 JOIN companies c ON c.company_id = p.company_id
                 JOIN semesters s ON s.semester_id = p.semester_id
                 JOIN users su ON su.user_id = ap.student_id
                 JOIN student_profiles sp ON sp.student_id = ap.student_id
                 JOIN academic_programs prog ON prog.program_id = sp.program_id
                 JOIN users ev ON ev.user_id = a.$evaluatorCol
                 LEFT JOIN $table e ON e.assignment_id = a.assignment_id";
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function castRow(array $row): array
    {
        foreach (self::INT_FIELDS as $field) {
            if (array_key_exists($field, $row) && $row[$field] !== null) {
                $row[$field] = (int) $row[$field];
            }
        }

        return $row;
    }

    /** @param list<int|string|null> $values */
    private function run(string $sql, array $values): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($values as $i => $value) {
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_int($value) => PDO::PARAM_INT,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($i + 1, $value, $type);
        }
        $statement->execute();

        return $statement;
    }
}
