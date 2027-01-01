<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    /** Includes password_hash: never send a whole row to the browser. */
    private const ACCOUNT = 'SELECT user_id, role, company_id, full_name, email, password_hash,
        must_change_password, account_status FROM users';

    /** What Admin sees: no password_hash. */
    private const DETAILS = 'SELECT u.user_id, u.role, u.company_id, c.company_name, u.full_name, u.email, u.phone,
        u.must_change_password, u.account_status, u.created_at, u.last_login_at';

    private const FROM = ' FROM users u LEFT JOIN companies c ON c.company_id = u.company_id';

    /** Every foreign key to users (table => columns). UserTest compares this list with schema.sql. */
    public const REFERENCES = [
        'student_profiles' => ['student_id'],
        'company_proposals' => ['reviewed_by'],
        'internship_applications' => ['submitted_by', 'reviewed_by', 'proposed_lecturer_id'],
        'internship_assignments' => ['lecturer_id', 'company_supervisor_id'],
        'journal_feedback' => ['reviewer_id'],
        'notifications' => ['user_id'],
        'company_evaluations' => ['evaluator_id'],
        'lecturer_evaluations' => ['evaluator_id'],
        'final_grades' => ['adjusted_by'],
    ];

    private readonly Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->query(self::ACCOUNT . ' WHERE user_id = ?', [$id])->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return $this->db->query(self::ACCOUNT . ' WHERE email = ?', [$email])->fetch() ?: null;
    }

    /**
     * The same as find(), but nobody else can change or use the account until the transaction ends.
     *
     * @return array<string, mixed>|null
     */
    public function lock(int $id): ?array
    {
        return $this->db->query(self::ACCOUNT . ' WHERE user_id = ? FOR UPDATE', [$id])->fetch() ?: null;
    }

    /**
     * One account for the screen, without the password hash.
     *
     * @return array<string, mixed>|null
     */
    public function details(int $id): ?array
    {
        $row = $this->db->query(self::DETAILS . self::FROM . ' WHERE u.user_id = ?', [$id])->fetch();

        return $row === false ? null : self::toDetails($row);
    }

    /**
     * One page of the list. A filter that is null is not used.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(
        ?string $q,
        ?string $role,
        ?string $status,
        ?int $companyId,
        int $page,
        int $perPage,
    ): array {
        $where = ['1 = 1'];
        $values = [];
        if ($q !== null) {
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $like = '%' . addcslashes($q, '\\%_') . '%';
            array_push($values, $like, $like, $like);
        }
        foreach (['u.role' => $role, 'u.account_status' => $status, 'u.company_id' => $companyId] as $column => $value) {
            if ($value !== null) {
                $where[] = "$column = ?";
                $values[] = $value;
            }
        }
        $condition = self::FROM . ' WHERE ' . implode(' AND ', $where);

        $total = (int) $this->db->query("SELECT COUNT(*) $condition", $values)->fetchColumn();
        $rows = $this->db->query(
            self::DETAILS . " $condition ORDER BY u.full_name, u.user_id LIMIT ? OFFSET ?",
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return ['items' => array_map(self::toDetails(...), $rows), 'total' => $total];
    }

    /** True if any other table has a row of this account. */
    public function isUsed(int $id): bool
    {
        $checks = [];
        foreach (self::REFERENCES as $table => $columns) {
            foreach ($columns as $column) {
                $checks[] = "EXISTS (SELECT 1 FROM $table WHERE $column = ?)";
            }
        }

        return (bool) $this->db->query(
            'SELECT ' . implode(' OR ', $checks),
            array_fill(0, count($checks), $id)
        )->fetchColumn();
    }

    /**
     * A new account always has a temporary password.
     *
     * @param array{role: string, company_id: ?int, full_name: string, email: string, phone: ?string,
     *     account_status: string} $data
     */
    public function insert(array $data, string $passwordHash, string $createdAt): int
    {
        $this->db->query(
            'INSERT INTO users (role, company_id, full_name, email, phone, account_status, password_hash,
                must_change_password, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, TRUE, ?)',
            [...self::values($data), $passwordHash, $createdAt]
        );

        return (int) $this->db->pdo()->lastInsertId();
    }

    /**
     * @param array{role: string, company_id: ?int, full_name: string, email: string, phone: ?string,
     *     account_status: string} $data
     */
    public function update(int $id, array $data): void
    {
        $this->db->query(
            'UPDATE users SET role = ?, company_id = ?, full_name = ?, email = ?, phone = ?, account_status = ?
            WHERE user_id = ?',
            [...self::values($data), $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->query('DELETE FROM users WHERE user_id = ?', [$id]);
    }

    public function setLastLogin(int $id, string $time): void
    {
        $this->db->query('UPDATE users SET last_login_at = ? WHERE user_id = ?', [$time, $id]);
    }

    /** @param bool $mustChange true for a temporary password */
    public function setPassword(int $id, string $hash, bool $mustChange): void
    {
        $this->db->query(
            'UPDATE users SET password_hash = ?, must_change_password = ? WHERE user_id = ?',
            [$hash, $mustChange, $id]
        );
    }

    /**
     * @param array<string, mixed> $data
     * @return list<int|string|null>
     */
    private static function values(array $data): array
    {
        return [
            $data['role'], $data['company_id'], $data['full_name'], $data['email'], $data['phone'],
            $data['account_status'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function toDetails(array $row): array
    {
        return ['must_change_password' => (bool) $row['must_change_password']] + $row;
    }
}
