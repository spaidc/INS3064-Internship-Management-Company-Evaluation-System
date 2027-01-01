<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\User;
use PDO;
use PDOStatement;

/**
 * Data access for weekly_journals and read-only assignment/feedback context (FR-16, BR-06, BR-07, BR-23).
 * All SQL uses PDO prepared statements; no SQL lives in controllers or services.
 */
final class JournalRepository
{
    private const INT_FIELDS = [
        'journal_id',
        'assignment_id',
        'application_id',
        'week_number',
        'student_id',
        'lecturer_id',
        'company_supervisor_id',
        'position_id',
        'company_id',
        'semester_id',
        'journal_grace_days',
        'journal_late_days',
        'stale_after_days',
        'revision_due_days',
        'risk_missing_journals',
        'evaluation_due_days',
        'feedback_id',
        'reviewer_id',
    ];

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->pdo();
    }

    /**
     * Assignment metadata + semester compliance thresholds for calendar/stats/timeline calculations.
     *
     * @return array<string, mixed>|null
     */
    public function findAssignmentContext(int $assignmentId): ?array
    {
        $row = $this->run(
            self::assignmentContextSelect()
            . self::assignmentContextFrom()
            . ' WHERE a.assignment_id = ?',
            [$assignmentId]
        )->fetch();

        return $row !== false ? self::castRow($row) : null;
    }

    /**
     * Lists assignments visible to the current user (BR-12), newest semester first.
     *
     * @param array{q?: ?string, semester_id?: ?int, status?: ?string} $filters
     * @return list<array<string, mixed>>
     */
    public function listAccessibleAssignments(User $user, array $filters = []): array
    {
        $where = ['1 = 1'];
        $values = [];

        if ($user->role === User::STUDENT) {
            $where[] = 'ap.student_id = ?';
            $values[] = $user->id;
        } elseif ($user->role === User::LECTURER) {
            $where[] = 'a.lecturer_id = ?';
            $values[] = $user->id;
        } elseif ($user->role === User::COMPANY_SUPERVISOR) {
            $where[] = 'a.company_supervisor_id = ? AND p.company_id = ?';
            $values[] = $user->id;
            $values[] = (int) $user->companyId;
        }

        if (($filters['semester_id'] ?? null) !== null) {
            $where[] = 'p.semester_id = ?';
            $values[] = $filters['semester_id'];
        }

        if (($filters['status'] ?? null) !== null) {
            $where[] = 'a.status = ?';
            $values[] = $filters['status'];
        }

        if (($filters['q'] ?? null) !== null) {
            $like = '%' . addcslashes($filters['q'], '\\%_') . '%';
            $where[] = '(su.full_name LIKE ? OR sp.student_code LIKE ? OR c.company_name LIKE ? OR p.title LIKE ?)';
            array_push($values, $like, $like, $like, $like);
        }

        $rows = $this->run(
            self::assignmentContextSelect()
            . self::assignmentContextFrom()
            . ' WHERE ' . implode(' AND ', $where)
            . " ORDER BY CASE WHEN a.status = 'ACTIVE' THEN 0 ELSE 1 END,"
            . ' s.internship_start_date DESC, sp.student_code ASC, a.assignment_id ASC',
            $values
        )->fetchAll();

        return array_map([self::class, 'castRow'], $rows);
    }

    /**
     * Searches weekly journals visible to the current user (FR-26, BR-12).
     *
     * @param array{assignment_id?: ?int, semester_id?: ?int, status?: ?string, q?: ?string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(User $user, array $filters, int $page, int $perPage): array
    {
        $from = ' FROM weekly_journals wj'
            . ' JOIN internship_assignments a ON a.assignment_id = wj.assignment_id'
            . ' JOIN internship_applications ap ON ap.application_id = a.application_id'
            . ' JOIN internship_positions p ON p.position_id = ap.position_id'
            . ' JOIN companies c ON c.company_id = p.company_id'
            . ' JOIN semesters s ON s.semester_id = p.semester_id'
            . ' JOIN users su ON su.user_id = ap.student_id'
            . ' JOIN student_profiles sp ON sp.student_id = ap.student_id'
            . ' JOIN users lec ON lec.user_id = a.lecturer_id';

        $where = ['1 = 1'];
        $values = [];

        if ($user->role === User::STUDENT) {
            $where[] = 'ap.student_id = ?';
            $values[] = $user->id;
        } elseif ($user->role === User::LECTURER) {
            $where[] = 'a.lecturer_id = ?';
            $values[] = $user->id;
        } elseif ($user->role === User::COMPANY_SUPERVISOR) {
            $where[] = 'a.company_supervisor_id = ? AND p.company_id = ?';
            $values[] = $user->id;
            $values[] = (int) $user->companyId;
        }

        if (($filters['assignment_id'] ?? null) !== null) {
            $where[] = 'wj.assignment_id = ?';
            $values[] = $filters['assignment_id'];
        }

        if (($filters['semester_id'] ?? null) !== null) {
            $where[] = 'p.semester_id = ?';
            $values[] = $filters['semester_id'];
        }

        if (($filters['status'] ?? null) !== null) {
            $where[] = 'wj.status = ?';
            $values[] = $filters['status'];
        }

        if (($filters['q'] ?? null) !== null) {
            $like = '%' . addcslashes($filters['q'], '\\%_') . '%';
            $where[] = '(su.full_name LIKE ? OR sp.student_code LIKE ? OR wj.tasks_completed LIKE ? OR c.company_name LIKE ?)';
            array_push($values, $like, $like, $like, $like);
        }

        $condition = $from . ' WHERE ' . implode(' AND ', $where);
        $total = (int) $this->run("SELECT COUNT(*)$condition", $values)->fetchColumn();

        $rows = $this->run(
            'SELECT wj.*,'
            . ' a.status AS assignment_status,'
            . ' a.actual_start_date,'
            . ' a.actual_end_date,'
            . ' ap.student_id,'
            . ' sp.student_code,'
            . ' su.full_name AS student_name,'
            . ' lec.full_name AS lecturer_name,'
            . ' c.company_name,'
            . ' p.title AS position_title,'
            . ' s.semester_id,'
            . ' s.semester_name,'
            . ' s.internship_end_date,'
            . ' s.journal_grace_days,'
            . ' s.journal_late_days'
            . $condition
            . ' ORDER BY wj.updated_at DESC, wj.week_number DESC, wj.journal_id DESC'
            . ' LIMIT ? OFFSET ?',
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return [
            'items' => array_map([self::class, 'castRow'], $rows),
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public function find(int $journalId): ?array
    {
        $row = $this->run('SELECT * FROM weekly_journals WHERE journal_id = ?', [$journalId])->fetch();

        return $row !== false ? self::castRow($row) : null;
    }

    /** @return array<string, mixed>|null */
    public function findByAssignmentAndWeek(int $assignmentId, int $weekNumber): ?array
    {
        $row = $this->run(
            'SELECT * FROM weekly_journals WHERE assignment_id = ? AND week_number = ?',
            [$assignmentId, $weekNumber]
        )->fetch();

        return $row !== false ? self::castRow($row) : null;
    }

    /**
     * Locks one weekly_journals row until the transaction ends.
     *
     * @return array<string, mixed>|null
     */
    public function lock(int $journalId): ?array
    {
        $row = $this->run('SELECT * FROM weekly_journals WHERE journal_id = ? FOR UPDATE', [$journalId])->fetch();

        return $row !== false ? self::castRow($row) : null;
    }

    /**
     * All journals for one assignment ordered by week_number ASC.
     *
     * @return list<array<string, mixed>>
     */
    public function findByAssignment(int $assignmentId): array
    {
        $rows = $this->run(
            'SELECT * FROM weekly_journals WHERE assignment_id = ? ORDER BY week_number ASC',
            [$assignmentId]
        )->fetchAll();

        return array_map([self::class, 'castRow'], $rows);
    }

    /**
     * Feedback history for a list of journal IDs, newest first, grouped by journal_id.
     *
     * @param list<int> $journalIds
     * @return array<int, list<array<string, mixed>>>
     */
    public function findFeedbackByJournalIds(array $journalIds): array
    {
        if ($journalIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($journalIds), '?'));
        $rows = $this->run(
            "SELECT jf.*, u.full_name AS reviewer_name
             FROM journal_feedback jf
             JOIN users u ON u.user_id = jf.reviewer_id
             WHERE jf.journal_id IN ($placeholders)
             ORDER BY jf.created_at DESC, jf.feedback_id DESC",
            $journalIds
        )->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $cast = self::castRow($row);
            $grouped[(int) $cast['journal_id']][] = $cast;
        }

        return $grouped;
    }

    /**
     * Number of distinct weeks (1..$totalWeeks) that have a SUBMITTED or APPROVED journal (spec 5.2).
     */
    public function countCountedWeeks(int $assignmentId, int $totalWeeks): int
    {
        if ($totalWeeks < 1) {
            return 0;
        }

        return (int) $this->run(
            "SELECT COUNT(*)
             FROM weekly_journals
             WHERE assignment_id = ?
               AND week_number BETWEEN 1 AND ?
               AND status IN ('SUBMITTED', 'APPROVED')",
            [$assignmentId, $totalWeeks]
        )->fetchColumn();
    }

    /**
     * All NEEDS_REVISION journals for an assignment with their latest feedback timestamp (BR-10, spec 5.2).
     *
     * @return list<array<string, mixed>>
     */
    public function findNeedsRevisionDeadlines(int $assignmentId): array
    {
        $rows = $this->run(
            "SELECT wj.journal_id,
                    wj.week_number,
                    wj.updated_at,
                    MAX(jf.created_at) AS latest_feedback_at
             FROM weekly_journals wj
             LEFT JOIN journal_feedback jf ON jf.journal_id = wj.journal_id
             WHERE wj.assignment_id = ? AND wj.status = 'NEEDS_REVISION'
             GROUP BY wj.journal_id, wj.week_number, wj.updated_at
             ORDER BY wj.week_number ASC",
            [$assignmentId]
        )->fetchAll();

        return array_map([self::class, 'castRow'], $rows);
    }

    public function insert(
        int $assignmentId,
        int $weekNumber,
        ?string $tasksCompleted,
        ?string $hoursWorked,
        ?string $learningOutcomes,
        ?string $challenges,
        ?string $nextWeekPlan,
        string $updatedAt
    ): int {
        $this->run(
            "INSERT INTO weekly_journals (
                assignment_id, week_number, tasks_completed, hours_worked,
                learning_outcomes, challenges, next_week_plan,
                status, first_submitted_at, submitted_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, 'DRAFT', NULL, NULL, ?)",
            [
                $assignmentId,
                $weekNumber,
                $tasksCompleted,
                $hoursWorked,
                $learningOutcomes,
                $challenges,
                $nextWeekPlan,
                $updatedAt,
            ]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function updateContent(
        int $journalId,
        ?string $tasksCompleted,
        ?string $hoursWorked,
        ?string $learningOutcomes,
        ?string $challenges,
        ?string $nextWeekPlan,
        string $updatedAt
    ): void {
        $this->run(
            'UPDATE weekly_journals
             SET tasks_completed = ?,
                 hours_worked = ?,
                 learning_outcomes = ?,
                 challenges = ?,
                 next_week_plan = ?,
                 updated_at = ?
             WHERE journal_id = ?',
            [
                $tasksCompleted,
                $hoursWorked,
                $learningOutcomes,
                $challenges,
                $nextWeekPlan,
                $updatedAt,
                $journalId,
            ]
        );
    }

    public function markSubmitted(
        int $journalId,
        string $tasksCompleted,
        ?string $hoursWorked,
        ?string $learningOutcomes,
        ?string $challenges,
        ?string $nextWeekPlan,
        string $firstSubmittedAt,
        string $submittedAt
    ): void {
        $this->run(
            "UPDATE weekly_journals
             SET tasks_completed = ?,
                 hours_worked = ?,
                 learning_outcomes = ?,
                 challenges = ?,
                 next_week_plan = ?,
                 status = 'SUBMITTED',
                 first_submitted_at = ?,
                 submitted_at = ?,
                 updated_at = ?
             WHERE journal_id = ?",
            [
                $tasksCompleted,
                $hoursWorked,
                $learningOutcomes,
                $challenges,
                $nextWeekPlan,
                $firstSubmittedAt,
                $submittedAt,
                $submittedAt,
                $journalId,
            ]
        );
    }

    public function delete(int $journalId): void
    {
        $this->run('DELETE FROM weekly_journals WHERE journal_id = ?', [$journalId]);
    }

    private static function assignmentContextSelect(): string
    {
        return 'SELECT a.assignment_id,
                       a.application_id,
                       a.lecturer_id,
                       lec.full_name AS lecturer_name,
                       a.company_supervisor_id,
                       sup.full_name AS company_supervisor_name,
                       a.lecturer_note,
                       a.objectives,
                       a.actual_start_date,
                       a.actual_end_date,
                       a.status AS assignment_status,
                       a.status_note,
                       ap.student_id,
                       sp.student_code,
                       su.full_name AS student_name,
                       prog.program_code,
                       prog.program_name,
                       p.position_id,
                       p.title AS position_title,
                       c.company_id,
                       c.company_name,
                       s.semester_id,
                       s.semester_name,
                       s.status AS semester_status,
                       s.internship_start_date,
                       s.internship_end_date,
                       s.journal_grace_days,
                       s.journal_late_days,
                       s.stale_after_days,
                       s.revision_due_days,
                       s.risk_missing_journals,
                       s.min_journal_rate,
                       s.evaluation_due_days';
    }

    private static function assignmentContextFrom(): string
    {
        return ' FROM internship_assignments a
                 JOIN internship_applications ap ON ap.application_id = a.application_id
                 JOIN internship_positions p ON p.position_id = ap.position_id
                 JOIN companies c ON c.company_id = p.company_id
                 JOIN semesters s ON s.semester_id = p.semester_id
                 JOIN users su ON su.user_id = ap.student_id
                 JOIN student_profiles sp ON sp.student_id = ap.student_id
                 JOIN academic_programs prog ON prog.program_id = sp.program_id
                 JOIN users lec ON lec.user_id = a.lecturer_id
                 JOIN users sup ON sup.user_id = a.company_supervisor_id';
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
    private function run(string $sql, array $values = []): PDOStatement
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
