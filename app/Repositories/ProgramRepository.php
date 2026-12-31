<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** academic_programs. SQL is written only in repositories, and values only go in through "?". */
final class ProgramRepository
{
    private readonly Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * One page of the list. A filter that is null is not used.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(?string $q, ?bool $isActive, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $values = [];
        if ($q !== null) {
            $where[] = '(program_code LIKE ? OR program_name LIKE ? OR department_name LIKE ?)';
            // Without addcslashes, a search for "%" or "_" would find everything.
            $like = '%' . addcslashes($q, '\\%_') . '%';
            array_push($values, $like, $like, $like);
        }
        if ($isActive !== null) {
            $where[] = 'is_active = ?';
            $values[] = $isActive;
        }
        $condition = 'FROM academic_programs WHERE ' . implode(' AND ', $where);

        $total = (int) $this->db->query("SELECT COUNT(*) $condition", $values)->fetchColumn();
        $rows = $this->db->query(
            "SELECT * $condition ORDER BY program_code LIMIT ? OFFSET ?",
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return ['items' => array_map(self::toProgram(...), $rows), 'total' => $total];
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->query('SELECT * FROM academic_programs WHERE program_id = ?', [$id])->fetch();

        return $row === false ? null : self::toProgram($row);
    }

    /**
     * The same as find(), but nobody else can change or use the program until the transaction ends.
     *
     * @return array<string, mixed>|null
     */
    public function lock(int $id): ?array
    {
        $row = $this->db->query('SELECT * FROM academic_programs WHERE program_id = ? FOR UPDATE', [$id])->fetch();

        return $row === false ? null : self::toProgram($row);
    }

    /** True if a student or a position has this program. */
    public function isUsed(int $id): bool
    {
        return (bool) $this->db->query(
            'SELECT EXISTS (SELECT 1 FROM student_profiles WHERE program_id = ?)
                OR EXISTS (SELECT 1 FROM position_programs WHERE program_id = ?)',
            [$id, $id]
        )->fetchColumn();
    }

    /** @param array{program_code: string, program_name: string, department_name: ?string, is_active: bool} $data */
    public function insert(array $data): int
    {
        $this->db->query(
            'INSERT INTO academic_programs (program_code, program_name, department_name, is_active)
            VALUES (?, ?, ?, ?)',
            [$data['program_code'], $data['program_name'], $data['department_name'], $data['is_active']]
        );

        return (int) $this->db->pdo()->lastInsertId();
    }

    /** @param array{program_code: string, program_name: string, department_name: ?string, is_active: bool} $data */
    public function update(int $id, array $data): void
    {
        $this->db->query(
            'UPDATE academic_programs SET program_code = ?, program_name = ?, department_name = ?, is_active = ?
            WHERE program_id = ?',
            [$data['program_code'], $data['program_name'], $data['department_name'], $data['is_active'], $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->query('DELETE FROM academic_programs WHERE program_id = ?', [$id]);
    }

    /**
     * MariaDB returns BOOLEAN as 0 or 1, and JavaScript should get true or false.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function toProgram(array $row): array
    {
        return ['is_active' => (bool) $row['is_active']] + $row;
    }
}
