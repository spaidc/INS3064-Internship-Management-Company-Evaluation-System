<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use PDOStatement;

/** company_semester_quotas: one row per company and semester. */
final class QuotaRepository
{
    private const SELECT = "SELECT q.company_id, c.company_name, q.semester_id, s.semester_name, q.max_interns, q.note,
            (SELECT COUNT(*) FROM internship_positions p
                JOIN internship_applications a ON a.position_id = p.position_id AND a.status = 'APPROVED'
                WHERE p.company_id = q.company_id AND p.semester_id = q.semester_id) AS approved_count";

    private const FROM = ' FROM company_semester_quotas q
        JOIN companies c ON c.company_id = q.company_id
        JOIN semesters s ON s.semester_id = q.semester_id';

    private readonly PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /**
     * One page of the list, newest semester first. A filter that is null is not used.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(?int $companyId, ?int $semesterId, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $values = [];
        foreach (['q.company_id' => $companyId, 'q.semester_id' => $semesterId] as $column => $value) {
            if ($value !== null) {
                $where[] = "$column = ?";
                $values[] = $value;
            }
        }
        $condition = self::FROM . ' WHERE ' . implode(' AND ', $where);

        return [
            'items' => $this->run(
                self::SELECT . $condition . ' ORDER BY s.internship_start_date DESC, q.semester_id DESC,
                    c.company_name, q.company_id LIMIT ? OFFSET ?',
                [...$values, $perPage, ($page - 1) * $perPage]
            )->fetchAll(),
            'total' => (int) $this->run("SELECT COUNT(*)$condition", $values)->fetchColumn(),
        ];
    }

    /** @return array<string, mixed>|null */
    public function find(int $companyId, int $semesterId): ?array
    {
        return $this->run(
            self::SELECT . self::FROM . ' WHERE q.company_id = ? AND q.semester_id = ?',
            [$companyId, $semesterId]
        )->fetch() ?: null;
    }

    /**
     * Locks the quota until the transaction ends.
     *
     * @return array<string, mixed>|null null means that only the position capacities apply (BR-03)
     */
    public function lock(int $companyId, int $semesterId): ?array
    {
        return $this->run(
            'SELECT * FROM company_semester_quotas WHERE company_id = ? AND semester_id = ? FOR UPDATE',
            [$companyId, $semesterId]
        )->fetch() ?: null;
    }

    /**
     * Counts the company's approved applications in the semester and locks what it reads:
     * positions first, then applications. Lock the quota before calling it (spec 5.4).
     */
    public function lockApprovedCount(int $companyId, int $semesterId): int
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

    public function insert(int $companyId, int $semesterId, int $maxInterns, ?string $note): void
    {
        $this->run(
            'INSERT INTO company_semester_quotas (company_id, semester_id, max_interns, note) VALUES (?, ?, ?, ?)',
            [$companyId, $semesterId, $maxInterns, $note]
        );
    }

    public function update(int $companyId, int $semesterId, int $maxInterns, ?string $note): void
    {
        $this->run(
            'UPDATE company_semester_quotas SET max_interns = ?, note = ? WHERE company_id = ? AND semester_id = ?',
            [$maxInterns, $note, $companyId, $semesterId]
        );
    }

    public function delete(int $companyId, int $semesterId): void
    {
        $this->run(
            'DELETE FROM company_semester_quotas WHERE company_id = ? AND semester_id = ?',
            [$companyId, $semesterId]
        );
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
