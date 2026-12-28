<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use LogicException;
use mysqli;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Uses its own table in the configured database and removes it afterwards. */
final class DatabaseTest extends TestCase
{
    private const TABLE = 'zz_database_test';

    private Database $db;

    protected function setUp(): void
    {
        $this->db = Database::getInstance();
        $this->dropTable();
        $this->db->pdo()->exec(
            'CREATE TABLE ' . self::TABLE . " (id INT PRIMARY KEY, score DECIMAL(5,2) NOT NULL DEFAULT 0,
             status ENUM('A', 'B') NOT NULL DEFAULT 'A') ENGINE = InnoDB"
        );
    }

    protected function tearDown(): void
    {
        $this->dropTable();
    }

    public function testThereIsOneInstance(): void
    {
        self::assertSame($this->db, Database::getInstance());
    }

    public function testWrongValuesAreRefused(): void
    {
        foreach (["score = 'abc'", "status = 'WRONG'"] as $assignment) {
            try {
                $this->db->pdo()->exec('INSERT INTO ' . self::TABLE . " SET id = 1, $assignment");
                self::fail("Accepted: $assignment");
            } catch (PDOException) {
                self::assertSame([], $this->ids());
            }
        }
    }

    public function testSessionUsesVietnamTime(): void
    {
        self::assertSame('+07:00', $this->db->pdo()->query('SELECT @@session.time_zone')->fetchColumn());
    }

    public function testCommitsAndReturnsTheResult(): void
    {
        self::assertSame('done', $this->db->transaction(function (): string {
            $this->insert(1);
            return 'done';
        }));
        self::assertSame([1], $this->ids());
    }

    public function testNestedCallIsRolledBackWithTheOuterOne(): void
    {
        try {
            $this->db->transaction(function (): void {
                $this->db->transaction(fn () => $this->insert(1));
                throw new RuntimeException('outer');
            });
            self::fail('No exception');
        } catch (RuntimeException $e) {
            self::assertSame('outer', $e->getMessage());
        }
        self::assertSame([], $this->ids());
    }

    public function testHiddenNestedFailureCannotBeCommitted(): void
    {
        try {
            $this->db->transaction(function (): void {
                $this->insert(1);
                try {
                    $this->db->transaction(fn () => throw new RuntimeException('inner'));
                } catch (RuntimeException) {
                }
            });
            self::fail('No exception');
        } catch (LogicException) {
            self::assertSame([], $this->ids());
        }

        // The next transaction starts clean.
        $this->db->transaction(fn () => $this->insert(2));
        self::assertSame([2], $this->ids());
    }

    public function testAfterCommitWaitsForTheOuterCommit(): void
    {
        $log = [];
        $this->db->transaction(function () use (&$log): void {
            $this->db->transaction(function () use (&$log): void {
                $this->db->afterCommit(function () use (&$log): void {
                    $log[] = 'event';
                });
            });
            $log[] = 'work';
        });
        self::assertSame(['work', 'event'], $log);
    }

    public function testAfterCommitIsDroppedOnRollback(): void
    {
        $called = false;
        try {
            $this->db->transaction(function () use (&$called): void {
                $this->db->afterCommit(function () use (&$called): void {
                    $called = true;
                });
                throw new RuntimeException();
            });
        } catch (RuntimeException) {
        }
        $this->db->transaction(fn () => $this->insert(1));
        self::assertFalse($called);
    }

    public function testOtherErrorsAreNotRetried(): void
    {
        $runs = 0;
        try {
            $this->db->transaction(function () use (&$runs): void {
                $runs++;
                $this->insert(1);
                $this->insert(1);
            });
            self::fail('No exception');
        } catch (PDOException) {
            self::assertSame(1, $runs);
        }
    }

    /** A second connection really causes error 1213, inside a nested call. */
    public function testDeadlockIsRetriedOnce(): void
    {
        foreach (range(1, 20) as $id) {
            $this->insert($id);
        }
        $config = require dirname(__DIR__) . '/config/database.php';
        $other = new mysqli($config['host'], $config['user'], $config['password'], $config['name'], $config['port']);
        $other->begin_transaction();
        // More changed rows than ours, so MariaDB chooses our transaction as the victim.
        $other->query('UPDATE ' . self::TABLE . ' SET score = 1 WHERE id > 1');

        $runs = 0;
        $events = 0;
        $this->db->transaction(function () use (&$runs, &$events, $other): void {
            $runs++;
            $this->db->afterCommit(function () use (&$events): void {
                $events++;
            });
            if ($runs === 2) {
                $other->reap_async_query();
                $other->commit();
            }
            $this->update(1);
            if ($runs === 1) {
                $other->query('UPDATE ' . self::TABLE . ' SET score = 1 WHERE id = 1', MYSQLI_ASYNC);
                usleep(200_000);
            }
            $this->db->transaction(fn () => $this->update(2));
        });
        $other->close();

        self::assertSame(2, $runs);
        self::assertSame(1, $events);
        self::assertSame(
            ['5.00', '5.00', '1.00'],
            $this->db->pdo()->query('SELECT score FROM ' . self::TABLE . ' WHERE id <= 3 ORDER BY id')
                ->fetchAll(\PDO::FETCH_COLUMN)
        );
    }

    private function insert(int $id): void
    {
        $this->db->pdo()->prepare('INSERT INTO ' . self::TABLE . ' (id) VALUES (?)')->execute([$id]);
    }

    private function update(int $id): void
    {
        $this->db->pdo()->prepare('UPDATE ' . self::TABLE . ' SET score = 5 WHERE id = ?')->execute([$id]);
    }

    /** @return list<int> */
    private function ids(): array
    {
        return $this->db->pdo()->query('SELECT id FROM ' . self::TABLE . ' ORDER BY id')->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function dropTable(): void
    {
        $this->db->pdo()->exec('DROP TABLE IF EXISTS ' . self::TABLE);
    }
}
