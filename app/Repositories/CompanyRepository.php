<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** companies, and the supervisors that belong to a company. */
final class CompanyRepository
{
    /** The columns of the form. They are fixed names, so they may be put in the SQL text. */
    private const COLUMNS = [
        'company_name', 'tax_code', 'contact_email', 'contact_phone', 'industry', 'website', 'address',
        'description', 'status',
    ];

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
    public function search(?string $q, ?string $status, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $values = [];
        if ($q !== null) {
            $where[] = '(company_name LIKE ? OR tax_code LIKE ? OR industry LIKE ? OR contact_email LIKE ?)';
            $like = '%' . addcslashes($q, '\\%_') . '%';
            array_push($values, $like, $like, $like, $like);
        }
        if ($status !== null) {
            $where[] = 'status = ?';
            $values[] = $status;
        }
        $condition = 'FROM companies WHERE ' . implode(' AND ', $where);

        $total = (int) $this->db->query("SELECT COUNT(*) $condition", $values)->fetchColumn();
        // Two companies may have the same name, so the ID keeps the pages stable.
        $items = $this->db->query(
            "SELECT * $condition ORDER BY company_name, company_id LIMIT ? OFFSET ?",
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return ['items' => $items, 'total' => $total];
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->query('SELECT * FROM companies WHERE company_id = ?', [$id])->fetch() ?: null;
    }

    /**
     * The same as find(), but nobody else can change or use the company until the transaction ends.
     *
     * @return array<string, mixed>|null
     */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM companies WHERE company_id = ? FOR UPDATE', [$id])->fetch() ?: null;
    }

    /**
     * Another company with this name, or null. The collation ignores upper case and accents.
     *
     * @return array<string, mixed>|null
     */
    public function findSameName(string $name, int $exceptId): ?array
    {
        return $this->db->query(
            'SELECT * FROM companies WHERE company_name = ? AND company_id <> ? ORDER BY company_id LIMIT 1',
            [$name, $exceptId]
        )->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> never with password_hash */
    public function supervisors(int $id): array
    {
        return $this->db->query(
            'SELECT user_id, full_name, email, phone, account_status FROM users
            WHERE company_id = ? ORDER BY full_name, user_id',
            [$id]
        )->fetchAll();
    }

    /** True if a supervisor, a position or a quota belongs to this company. */
    public function isUsed(int $id): bool
    {
        return (bool) $this->db->query(
            'SELECT EXISTS (SELECT 1 FROM users WHERE company_id = ?)
                OR EXISTS (SELECT 1 FROM internship_positions WHERE company_id = ?)
                OR EXISTS (SELECT 1 FROM company_semester_quotas WHERE company_id = ?)',
            [$id, $id, $id]
        )->fetchColumn();
    }

    /** @param array<string, ?string> $data one value for each of COLUMNS */
    public function insert(array $data, string $createdAt): int
    {
        $this->db->query(
            'INSERT INTO companies (' . implode(', ', self::COLUMNS) . ', created_at)
            VALUES (' . str_repeat('?, ', count(self::COLUMNS)) . '?)',
            [...self::values($data), $createdAt]
        );

        return (int) $this->db->pdo()->lastInsertId();
    }

    /** @param array<string, ?string> $data one value for each of COLUMNS */
    public function update(int $id, array $data): void
    {
        $this->db->query(
            'UPDATE companies SET ' . implode(' = ?, ', self::COLUMNS) . ' = ? WHERE company_id = ?',
            [...self::values($data), $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->query('DELETE FROM companies WHERE company_id = ?', [$id]);
    }

    /**
     * @param array<string, ?string> $data
     * @return list<?string> in the order of COLUMNS
     */
    private static function values(array $data): array
    {
        return array_map(static fn (string $column): ?string => $data[$column], self::COLUMNS);
    }
}
