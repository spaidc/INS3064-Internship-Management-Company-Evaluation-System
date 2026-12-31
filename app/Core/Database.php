<?php

declare(strict_types=1);

namespace App\Core;

use LogicException;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

/**
 * Singleton: the whole request shares one connection, so all repositories
 * take part in the same transaction.
 */
final class Database
{
    private const DEADLOCK = 1213;
    private const DUPLICATE_KEY = 1062;

    private static ?self $instance = null;

    private PDO $pdo;

    /** How many transaction() calls are running inside each other. */
    private int $depth = 0;

    /** True when a nested call failed: the outer call must not commit half the work. */
    private bool $failed = false;

    /** @var list<callable(): void> */
    private array $afterCommit = [];

    private function __construct()
    {
        /** @var array{host: string, port: int, name: string, user: string, password: string} $config */
        $config = require dirname(__DIR__, 2) . '/config/database.php';

        $this->pdo = new PDO(
            "mysql:host={$config['host']};port={$config['port']};dbname={$config['name']};charset=utf8mb4",
            $config['user'],
            $config['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        // XAMPP's MariaDB is not strict: it would save a wrong status as '' and 'abc' as 0.
        // The mode is the same as at the top of schema.sql.
        $this->pdo->exec(
            "SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,"
            . "ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', time_zone = '+07:00'"
        );
    }

    private function __clone()
    {
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /** For repositories. Do not call beginTransaction() on it; use transaction(). */
    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Runs one prepared statement. For repositories only:
     *
     *   $db->query('SELECT * FROM companies WHERE status = ? LIMIT ?', ['ACTIVE', 20])->fetchAll();
     *
     * @param list<int|string|bool|null> $values one for each "?"; never put a value in $sql itself
     */
    public function query(string $sql, array $values = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($values as $i => $value) {
            // LIMIT needs a real number, and execute($values) would send text. BOOLEAN columns hold 0 or 1.
            $value = is_bool($value) ? (int) $value : $value;
            $statement->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();

        return $statement;
    }

    /** True if a UNIQUE key refused the row, for example a program code that is already used. */
    public static function isDuplicate(PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === self::DUPLICATE_KEY;
    }

    /**
     * Runs $work in a transaction and returns its result. Any exception rolls everything back.
     *
     * A call inside another transaction() joins it: only the outermost call commits.
     * After a deadlock the outermost call runs $work once more, so $work must only
     * change the database. Put emails and similar effects in afterCommit().
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        if ($this->depth > 0) {
            return $this->join($work);
        }

        try {
            $result = $this->run($work);
        } catch (Throwable $e) {
            if (!self::isDeadlock($e)) {
                throw $e;
            }
            $result = $this->run($work);
        }

        $this->runAfterCommit();

        return $result;
    }

    /**
     * Runs $callback once the open transaction is committed, and never if it is rolled back.
     * Outside a transaction it runs immediately.
     *
     * @param callable(): void $callback
     */
    public function afterCommit(callable $callback): void
    {
        if ($this->depth === 0) {
            $callback();
            return;
        }
        $this->afterCommit[] = $callback;
    }

    private function join(callable $work): mixed
    {
        $this->depth++;
        try {
            return $work();
        } catch (Throwable $e) {
            $this->failed = true;
            throw $e;
        } finally {
            $this->depth--;
        }
    }

    private function run(callable $work): mixed
    {
        $this->failed = false;
        $this->afterCommit = [];
        $this->pdo->beginTransaction();
        $this->depth = 1;
        try {
            $result = $work();
            if ($this->failed) {
                throw new LogicException('A nested transaction failed, so the outer one cannot be committed.');
            }
            $this->pdo->commit();

            return $result;
        } catch (Throwable $e) {
            $this->afterCommit = [];
            // After a deadlock MariaDB has already rolled back, and rollBack() would throw.
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        } finally {
            $this->depth = 0;
        }
    }

    /** The data is saved by now, so a failing callback is logged and not reported as a failed request. */
    private function runAfterCommit(): void
    {
        $callbacks = $this->afterCommit;
        $this->afterCommit = [];
        foreach ($callbacks as $callback) {
            try {
                $callback();
            } catch (Throwable $e) {
                error_log('After commit: ' . $e);
            }
        }
    }

    private static function isDeadlock(Throwable $e): bool
    {
        for ($cause = $e; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof PDOException && ($cause->errorInfo[1] ?? null) === self::DEADLOCK) {
                return true;
            }
        }

        return false;
    }
}
