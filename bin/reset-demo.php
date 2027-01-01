<?php

declare(strict_types=1);

/**
 * Resets the database from database/schema.sql and database/seed.sql.
 *
 * Usage: php bin/reset-demo.php
 * Run this before demoing or testing, because seed.sql calculates dates
 * relative to the day it runs (spec 12.1).
 */

use App\Core\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the command line.\n";
    exit(1);
}

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
} else {
    require_once $root . '/app/Core/Env.php';
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

$envPath = $root . '/config/.env';
if (!is_file($envPath)) {
    fwrite(STDERR, "Missing config/.env. Copy config/.env.example to config/.env first.\n");
    exit(1);
}

try {
    Env::load($envPath);

    /** @var array{host: string, port: int, name: string, user: string, password: string} $db */
    $db = require $root . '/config/database.php';

    if (!preg_match('/^[A-Za-z0-9_]+$/', $db['name'])) {
        throw new RuntimeException('Invalid DB_NAME in config/.env: ' . $db['name']);
    }

    $schemaFile = $root . '/database/schema.sql';
    $seedFile = $root . '/database/seed.sql';
    foreach ([$schemaFile, $seedFile] as $file) {
        if (!is_file($file)) {
            throw new RuntimeException('Missing SQL file: ' . $file);
        }
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $serverPdo = new PDO(
        "mysql:host={$db['host']};port={$db['port']};charset=utf8mb4",
        $db['user'],
        $db['password'],
        $options
    );
    $serverPdo->exec(
        "CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );

    $pdo = new PDO(
        "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",
        $db['user'],
        $db['password'],
        $options
    );
    $pdo->exec(
        "SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,"
        . "ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', time_zone = '+07:00'"
    );

    dropAllTables($pdo);

    $schemaCount = runSqlFile($pdo, $schemaFile);
    $seedCount = runSqlFile($pdo, $seedFile);

    // Clear daily-compliance marker if present so demo compliance runs fresh.
    $marker = $root . '/storage/compliance_last_run.txt';
    if (is_file($marker)) {
        @unlink($marker);
    }

    echo "Reset complete for database `{$db['name']}`.\n";
    echo "Executed {$schemaCount} statement(s) from database/schema.sql and {$seedCount} statement(s) from database/seed.sql.\n";

    $tables = [
        'academic_programs',
        'companies',
        'users',
        'student_profiles',
        'semesters',
        'internship_positions',
        'position_programs',
        'company_semester_quotas',
        'company_proposals',
        'internship_applications',
        'internship_assignments',
        'internship_milestones',
        'weekly_journals',
        'journal_feedback',
        'company_evaluations',
        'lecturer_evaluations',
        'final_grades',
        'notifications',
    ];
    foreach ($tables as $table) {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        echo sprintf("  %-26s %d\n", $table . ':', $count);
    }
    echo "Demo password for all seeded accounts: Demo@1234\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Reset failed: ' . $e->getMessage() . "\n");
    exit(1);
}

function dropAllTables(PDO $pdo): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        /** @var list<string> $tables */
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $escaped = str_replace('`', '``', (string) $table);
            $pdo->exec("DROP TABLE IF EXISTS `{$escaped}`");
        }
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}

function runSqlFile(PDO $pdo, string $path): int
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Cannot read SQL file: ' . $path);
    }

    // Strip UTF-8 BOM if present.
    if (str_starts_with($sql, "\xEF\xBB\xBF")) {
        $sql = substr($sql, 3);
    }

    $executed = 0;
    foreach (splitSqlStatements($sql) as $statement) {
        $pdo->exec($statement);
        $executed++;
    }

    return $executed;
}

/**
 * Splits a SQL script into individual statements while respecting single-quoted
 * string literals, line comments (-- and #) and block comments (/* ... *\/).
 *
 * @return list<string>
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $inSingleQuote = false;
    $inDoubleQuote = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $length; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $buffer .= $ch;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingleQuote && !$inDoubleQuote && !$inBacktick) {
            if ($ch === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $inLineComment = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($inSingleQuote) {
            $buffer .= $ch;
            if ($ch === '\\' && $next !== '') {
                $buffer .= $next;
                $i++;
            } elseif ($ch === "'") {
                if ($next === "'") {
                    $buffer .= $next;
                    $i++;
                } else {
                    $inSingleQuote = false;
                }
            }
            continue;
        }

        if ($inDoubleQuote) {
            $buffer .= $ch;
            if ($ch === '\\' && $next !== '') {
                $buffer .= $next;
                $i++;
            } elseif ($ch === '"') {
                $inDoubleQuote = false;
            }
            continue;
        }

        if ($inBacktick) {
            $buffer .= $ch;
            if ($ch === '`') {
                $inBacktick = false;
            }
            continue;
        }

        if ($ch === "'") {
            $inSingleQuote = true;
            $buffer .= $ch;
            continue;
        }
        if ($ch === '"') {
            $inDoubleQuote = true;
            $buffer .= $ch;
            continue;
        }
        if ($ch === '`') {
            $inBacktick = true;
            $buffer .= $ch;
            continue;
        }

        if ($ch === ';') {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}
