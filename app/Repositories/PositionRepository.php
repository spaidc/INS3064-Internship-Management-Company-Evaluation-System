<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use PDOStatement;

/** internship_positions and position_programs. */
final class PositionRepository
{
    private const COLUMNS = [
        'company_id', 'semester_id', 'title', 'description', 'requirements', 'work_location',
        'work_mode', 'capacity', 'application_deadline', 'status',
    ];

    private const APPROVED = "(SELECT COUNT(*) FROM internship_applications a
        WHERE a.position_id = p.position_id AND a.status = 'APPROVED')";

    /** BR-03: the position is full, or its company is full for the semester. Calculated, never stored. */
    private const IS_FULL = '(' . self::APPROVED . " >= p.capacity OR EXISTS (
        SELECT 1 FROM company_semester_quotas q
        WHERE q.company_id = p.company_id AND q.semester_id = p.semester_id AND q.max_interns <= (
            SELECT COUNT(*) FROM internship_positions p2
            JOIN internship_applications a2 ON a2.position_id = p2.position_id AND a2.status = 'APPROVED'
            WHERE p2.company_id = p.company_id AND p2.semester_id = p.semester_id)))";

    private const FROM = ' FROM internship_positions p
        JOIN companies c ON c.company_id = p.company_id
        JOIN semesters s ON s.semester_id = p.semester_id';

    private readonly PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /**
     * One page of the list, newest first. A filter that is null is not used.
     *
     * @param array{q?: ?string, program_id?: ?int, company_id?: ?int, semester_id?: ?int,
     *     status?: ?string, work_mode?: ?string, semester_status?: ?string} $filters
     * @param string|null $availableAt only positions with a free place whose deadline is not before this time
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(array $filters, ?string $availableAt, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $values = [];
        if (($filters['q'] ?? null) !== null) {
            $where[] = '(p.title LIKE ? OR c.company_name LIKE ?)';
            $like = '%' . addcslashes($filters['q'], '\\%_') . '%';
            array_push($values, $like, $like);
        }
        if (($filters['program_id'] ?? null) !== null) {
            $where[] = 'EXISTS (SELECT 1 FROM position_programs pp
                WHERE pp.position_id = p.position_id AND pp.program_id = ?)';
            $values[] = $filters['program_id'];
        }
        foreach ([
            'company_id' => 'p.company_id', 'semester_id' => 'p.semester_id', 'status' => 'p.status',
            'work_mode' => 'p.work_mode', 'semester_status' => 's.status',
        ] as $filter => $column) {
            if (($filters[$filter] ?? null) !== null) {
                $where[] = "$column = ?";
                $values[] = $filters[$filter];
            }
        }
        if ($availableAt !== null) {
            $where[] = 'p.application_deadline >= ? AND NOT ' . self::IS_FULL;
            $values[] = $availableAt;
        }
        $condition = self::FROM . ' WHERE ' . implode(' AND ', $where);

        $total = (int) $this->run("SELECT COUNT(*)$condition", $values)->fetchColumn();
        $items = $this->run(
            'SELECT p.position_id, p.company_id, c.company_name, p.semester_id, s.semester_name, p.title,
                p.work_location, p.work_mode, p.capacity, p.application_deadline, p.status, p.created_at,
                ' . self::APPROVED . ' AS approved_count, ' . self::IS_FULL . " AS is_full
            $condition ORDER BY p.created_at DESC, p.position_id DESC LIMIT ? OFFSET ?",
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return ['items' => $this->withPrograms($items), 'total' => $total];
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $rows = $this->run(
            'SELECT p.*, c.company_name, c.status AS company_status, s.semester_name, s.status AS semester_status,
                ' . self::APPROVED . ' AS approved_count, ' . self::IS_FULL . ' AS is_full'
            . self::FROM . ' WHERE p.position_id = ?',
            [$id]
        )->fetchAll();

        return $this->withPrograms($rows)[0] ?? null;
    }

    /**
     * Locks the position until the transaction ends.
     *
     * @return array<string, mixed>|null
     */
    public function lock(int $id): ?array
    {
        return $this->run('SELECT * FROM internship_positions WHERE position_id = ? FOR UPDATE', [$id])
            ->fetch() ?: null;
    }

    /**
     * Every application for the position, locked. Lock the position first (spec 5.4).
     *
     * @return list<array{status: string, program_id: int}> program_id is the student's program
     */
    public function lockApplications(int $id): array
    {
        $applications = $this->run(
            'SELECT student_id, status FROM internship_applications WHERE position_id = ? FOR UPDATE',
            [$id]
        )->fetchAll();
        if ($applications === []) {
            return [];
        }
        // Read without a lock: student_profiles comes before positions in the lock order.
        $programs = $this->run(
            'SELECT student_id, program_id FROM student_profiles WHERE student_id IN ('
                . self::marks($applications) . ')',
            array_column($applications, 'student_id')
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        return array_map(
            fn (array $row): array => ['status' => $row['status'], 'program_id' => $programs[$row['student_id']]],
            $applications
        );
    }

    /** True if the position was created by approving a company proposal (BR-15). */
    public function isFromProposal(int $id): bool
    {
        return $this->run('SELECT 1 FROM company_proposals WHERE approved_position_id = ?', [$id])->fetch() !== false;
    }

    /** @param array<string, int|string|null> $data every name in COLUMNS */
    public function insert(array $data, string $createdAt): int
    {
        $this->run(
            'INSERT INTO internship_positions (' . implode(', ', self::COLUMNS) . ', created_at)
            VALUES (' . self::marks(self::COLUMNS) . ', ?)',
            [...self::values($data), $createdAt]
        );

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, int|string|null> $data every name in COLUMNS */
    public function update(int $id, array $data): void
    {
        $this->run(
            'UPDATE internship_positions SET ' . implode(' = ?, ', self::COLUMNS) . ' = ? WHERE position_id = ?',
            [...self::values($data), $id]
        );
    }

    /** Its programs are deleted with it (CASCADE). */
    public function delete(int $id): void
    {
        $this->run('DELETE FROM internship_positions WHERE position_id = ?', [$id]);
    }

    /** @return list<int> */
    public function programIds(int $id): array
    {
        return $this->run('SELECT program_id FROM position_programs WHERE position_id = ? ORDER BY program_id', [$id])
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @param list<int> $programIds the complete new list */
    public function savePrograms(int $id, array $programIds): void
    {
        $current = $this->programIds($id);
        foreach (array_diff($current, $programIds) as $programId) {
            $this->run('DELETE FROM position_programs WHERE position_id = ? AND program_id = ?', [$id, $programId]);
        }
        foreach (array_diff($programIds, $current) as $programId) {
            $this->run('INSERT INTO position_programs (position_id, program_id) VALUES (?, ?)', [$id, $programId]);
        }
    }

    /** ACTIVE or INACTIVE; null if the company does not exist. */
    public function companyStatus(int $companyId): ?string
    {
        return $this->run('SELECT status FROM companies WHERE company_id = ?', [$companyId])->fetchColumn() ?: null;
    }

    /** DRAFT, ACTIVE or CLOSED; null if the semester does not exist. */
    public function semesterStatus(int $semesterId): ?string
    {
        return $this->run('SELECT status FROM semesters WHERE semester_id = ?', [$semesterId])->fetchColumn() ?: null;
    }

    /**
     * Those of the given programs that exist and are in use.
     *
     * @param list<int> $programIds
     * @return list<int>
     */
    public function activePrograms(array $programIds): array
    {
        return $programIds === [] ? [] : $this->run(
            'SELECT program_id FROM academic_programs WHERE is_active = 1 AND program_id IN ('
                . self::marks($programIds) . ')',
            $programIds
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Adds "programs" to each position, with one query for the whole page.
     *
     * @param list<array<string, mixed>> $positions
     * @return list<array<string, mixed>>
     */
    private function withPrograms(array $positions): array
    {
        if ($positions === []) {
            return [];
        }
        $programs = [];
        foreach ($this->run(
            'SELECT pp.position_id, g.program_id, g.program_code, g.program_name
            FROM position_programs pp JOIN academic_programs g ON g.program_id = pp.program_id
            WHERE pp.position_id IN (' . self::marks($positions) . ') ORDER BY g.program_code',
            array_column($positions, 'position_id')
        ) as $row) {
            $positionId = $row['position_id'];
            unset($row['position_id']);
            $programs[$positionId][] = $row;
        }
        foreach ($positions as &$position) {
            $position['is_full'] = (bool) $position['is_full'];
            $position['programs'] = $programs[$position['position_id']] ?? [];
        }

        return $positions;
    }

    /**
     * @param array<string, int|string|null> $data
     * @return list<int|string|null>
     */
    private static function values(array $data): array
    {
        return array_map(fn (string $column): int|string|null => $data[$column], self::COLUMNS);
    }

    /** @param array<mixed> $values */
    private static function marks(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }

    /** @param list<int|string|null> $values */
    private function run(string $sql, array $values): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($values as $i => $value) {
            // LIMIT needs a real number, and execute($values) would send text.
            $statement->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();

        return $statement;
    }
}
