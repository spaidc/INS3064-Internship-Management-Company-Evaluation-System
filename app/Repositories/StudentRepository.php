<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** student_profiles, always together with the account in users (same ID). */
final class StudentRepository
{
    /** No password_hash: these rows go to the browser. */
    private const DETAILS = 'SELECT s.student_id, s.student_code, s.program_id, p.program_code, p.program_name,
        s.cohort, s.internship_eligible, s.profile_note, u.full_name, u.email, u.phone, u.account_status,
        u.must_change_password, u.last_login_at';

    private const FROM = ' FROM student_profiles s
        JOIN users u ON u.user_id = s.student_id
        JOIN academic_programs p ON p.program_id = s.program_id';

    /** Every foreign key to student_profiles (table => column). StudentTest compares it with schema.sql. */
    public const REFERENCES = ['company_proposals' => 'student_id', 'internship_applications' => 'student_id'];

    private readonly Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->query(self::DETAILS . self::FROM . ' WHERE s.student_id = ?', [$id])->fetch();

        return $row === false ? null : self::toStudent($row);
    }

    /**
     * Only the profile. Applications and proposals lock this row first too (spec 5.4).
     *
     * @return array<string, mixed>|null
     */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM student_profiles WHERE student_id = ? FOR UPDATE', [$id])->fetch() ?: null;
    }

    /**
     * One page of the list. A filter that is null is not used.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(
        ?string $q,
        ?int $programId,
        ?bool $eligible,
        ?string $status,
        int $page,
        int $perPage,
    ): array {
        $where = ['1 = 1'];
        $values = [];
        if ($q !== null) {
            $where[] = '(s.student_code LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
            $like = '%' . addcslashes($q, '\\%_') . '%';
            array_push($values, $like, $like, $like);
        }
        $filters = ['s.program_id' => $programId, 's.internship_eligible' => $eligible, 'u.account_status' => $status];
        foreach ($filters as $column => $value) {
            if ($value !== null) {
                $where[] = "$column = ?";
                $values[] = $value;
            }
        }
        $condition = self::FROM . ' WHERE ' . implode(' AND ', $where);

        $total = (int) $this->db->query("SELECT COUNT(*) $condition", $values)->fetchColumn();
        $rows = $this->db->query(
            self::DETAILS . " $condition ORDER BY s.student_code LIMIT ? OFFSET ?",
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return ['items' => array_map(self::toStudent(...), $rows), 'total' => $total];
    }

    /** True if the student has an application or a proposal. */
    public function isUsed(int $id): bool
    {
        $checks = [];
        foreach (self::REFERENCES as $table => $column) {
            $checks[] = "EXISTS (SELECT 1 FROM $table WHERE $column = ?)";
        }

        return (bool) $this->db->query(
            'SELECT ' . implode(' OR ', $checks),
            array_fill(0, count($checks), $id)
        )->fetchColumn();
    }

    /**
     * True if every position that approved this student accepts the program (BR-13). Call it after lock():
     * an approval needs the same lock, so no application of this student can change in between.
     */
    public function approvedPositionsAccept(int $id, int $programId): bool
    {
        $positions = $this->db->query(
            "SELECT position_id FROM internship_applications
            WHERE student_id = ? AND status = 'APPROVED' ORDER BY position_id",
            [$id]
        )->fetchAll();
        foreach ($positions as ['position_id' => $positionId]) {
            // The position first, because saving a position locks it before its programs.
            $this->db->query('SELECT 1 FROM internship_positions WHERE position_id = ? FOR UPDATE', [$positionId])->fetch();
            $accepted = $this->db->query(
                'SELECT 1 FROM position_programs WHERE position_id = ? AND program_id = ? FOR UPDATE',
                [$positionId, $programId]
            )->fetch();
            if ($accepted === false) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, mixed> $data */
    public function insert(int $id, array $data): void
    {
        $this->db->query(
            'INSERT INTO student_profiles (student_code, program_id, cohort, internship_eligible, profile_note, student_id)
            VALUES (?, ?, ?, ?, ?, ?)',
            [...self::values($data), $id]
        );
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $this->db->query(
            'UPDATE student_profiles SET student_code = ?, program_id = ?, cohort = ?, internship_eligible = ?,
                profile_note = ?
            WHERE student_id = ?',
            [...self::values($data), $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->query('DELETE FROM student_profiles WHERE student_id = ?', [$id]);
    }

    /**
     * @param array<string, mixed> $data
     * @return list<int|string|bool|null>
     */
    private static function values(array $data): array
    {
        return [
            $data['student_code'], $data['program_id'], $data['cohort'], $data['internship_eligible'],
            $data['profile_note'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function toStudent(array $row): array
    {
        return [
            'internship_eligible' => (bool) $row['internship_eligible'],
            'must_change_password' => (bool) $row['must_change_password'],
        ] + $row;
    }
}
