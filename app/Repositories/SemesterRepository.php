<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use PDOStatement;

/** Data access for semesters (FR-04, FR-20, BR-11). */
final class SemesterRepository
{
    private const COLUMNS = [
        'semester_name',
        'registration_open_at',
        'registration_close_at',
        'internship_start_date',
        'internship_end_date',
        'company_weight',
        'lecturer_weight',
        'passing_score',
        'journal_grace_days',
        'journal_late_days',
        'stale_after_days',
        'revision_due_days',
        'risk_missing_journals',
        'min_journal_rate',
        'evaluation_due_days',
        'status',
    ];

    private const INT_FIELDS = [
        'semester_id',
        'journal_grace_days',
        'journal_late_days',
        'stale_after_days',
        'revision_due_days',
        'risk_missing_journals',
        'evaluation_due_days',
        'positions_count',
        'active_assignments_count',
    ];

    private const SELECT_FIELDS = "SELECT s.*,
        (SELECT COUNT(*) FROM internship_positions p WHERE p.semester_id = s.semester_id) AS positions_count,
        (SELECT COUNT(*) FROM internship_assignments a
            JOIN internship_applications ap ON ap.application_id = a.application_id
            JOIN internship_positions p ON p.position_id = ap.position_id
            WHERE p.semester_id = s.semester_id AND a.status = 'ACTIVE') AS active_assignments_count
        FROM semesters s";

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->pdo();
    }

    /**
     * Searches semesters ordered newest internship start first.
     *
     * @param array{q?: ?string, status?: ?string, exclude_draft?: bool} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(array $filters, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $values = [];

        if (($filters['q'] ?? null) !== null) {
            $where[] = 's.semester_name LIKE ?';
            $values[] = '%' . addcslashes($filters['q'], '\\%_') . '%';
        }
        if (($filters['status'] ?? null) !== null) {
            $where[] = 's.status = ?';
            $values[] = $filters['status'];
        }
        if (!empty($filters['exclude_draft'])) {
            $where[] = "s.status <> 'DRAFT'";
        }

        $condition = ' WHERE ' . implode(' AND ', $where);
        $total = (int) $this->run("SELECT COUNT(*) FROM semesters s$condition", $values)->fetchColumn();

        $rows = $this->run(
            self::SELECT_FIELDS . "$condition ORDER BY s.internship_start_date DESC, s.semester_id DESC LIMIT ? OFFSET ?",
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return [
            'items' => array_map([self::class, 'castRow'], $rows),
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->run(self::SELECT_FIELDS . ' WHERE s.semester_id = ?', [$id])->fetch();

        return $row !== false ? self::castRow($row) : null;
    }

    /**
     * Locks the semester row until the transaction ends.
     *
     * @return array<string, mixed>|null
     */
    public function lock(int $id): ?array
    {
        $row = $this->run('SELECT * FROM semesters WHERE semester_id = ? FOR UPDATE', [$id])->fetch();

        return $row !== false ? self::castRow($row) : null;
    }

    /** @param array<string, int|string|null> $data every name in COLUMNS */
    public function insert(array $data): int
    {
        $marks = implode(', ', array_fill(0, count(self::COLUMNS), '?'));
        $this->run(
            'INSERT INTO semesters (' . implode(', ', self::COLUMNS) . ") VALUES ($marks)",
            self::values($data)
        );

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, int|string|null> $data every name in COLUMNS */
    public function update(int $id, array $data): void
    {
        $assignments = implode(' = ?, ', self::COLUMNS) . ' = ?';
        $this->run(
            "UPDATE semesters SET $assignments WHERE semester_id = ?",
            [...self::values($data), $id]
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM semesters WHERE semester_id = ?', [$id]);
    }

    /** True if positions, proposals, or company quotas reference this semester (ON DELETE RESTRICT). */
    public function hasReferences(int $id): bool
    {
        $row = $this->run(
            'SELECT 1 WHERE
                EXISTS (SELECT 1 FROM internship_positions WHERE semester_id = ?)
                OR EXISTS (SELECT 1 FROM company_proposals WHERE semester_id = ?)
                OR EXISTS (SELECT 1 FROM company_semester_quotas WHERE semester_id = ?)',
            [$id, $id, $id]
        )->fetchColumn();

        return $row !== false;
    }

    /**
     * Lists unfinished (ACTIVE) assignments belonging to this semester (section 9, gap 4).
     *
     * @return list<array{
     *     assignment_id: int,
     *     student_id: int,
     *     student_code: string,
     *     student_name: string,
     *     company_name: string,
     *     position_title: string,
     *     status: string
     * }>
     */
    public function activeAssignments(int $semesterId): array
    {
        $rows = $this->run(
            "SELECT a.assignment_id,
                    ap.student_id,
                    sp.student_code,
                    u.full_name AS student_name,
                    c.company_name,
                    p.title AS position_title,
                    a.status
             FROM internship_assignments a
             JOIN internship_applications ap ON ap.application_id = a.application_id
             JOIN internship_positions p ON p.position_id = ap.position_id
             JOIN companies c ON c.company_id = p.company_id
             JOIN users u ON u.user_id = ap.student_id
             JOIN student_profiles sp ON sp.student_id = ap.student_id
             WHERE p.semester_id = ? AND a.status = 'ACTIVE'
             ORDER BY sp.student_code ASC, a.assignment_id ASC",
            [$semesterId]
        )->fetchAll();

        return array_map(static function (array $row): array {
            $row['assignment_id'] = (int) $row['assignment_id'];
            $row['student_id'] = (int) $row['student_id'];

            return $row;
        }, $rows);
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

    /**
     * @param array<string, int|string|null> $data
     * @return list<int|string|null>
     */
    private static function values(array $data): array
    {
        return array_map(fn (string $column): int|string|null => $data[$column], self::COLUMNS);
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
