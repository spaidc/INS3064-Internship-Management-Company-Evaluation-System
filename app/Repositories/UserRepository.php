<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    /** Includes password_hash: never send a whole row to the browser. */
    private const ACCOUNT = 'SELECT user_id, role, company_id, full_name, email, password_hash,
        must_change_password, account_status FROM users';

    private readonly PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->account(' WHERE user_id = ?', $id);
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return $this->account(' WHERE email = ?', $email);
    }

    public function setLastLogin(int $id, string $time): void
    {
        $this->pdo->prepare('UPDATE users SET last_login_at = ? WHERE user_id = ?')->execute([$time, $id]);
    }

    /** @param bool $mustChange true for a temporary password */
    public function setPassword(int $id, string $hash, bool $mustChange): void
    {
        $this->pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = ? WHERE user_id = ?')
            ->execute([$hash, (int) $mustChange, $id]);
    }

    /** @return array<string, mixed>|null */
    private function account(string $where, int|string $value): ?array
    {
        $statement = $this->pdo->prepare(self::ACCOUNT . $where);
        $statement->execute([$value]);

        return $statement->fetch() ?: null;
    }
}
