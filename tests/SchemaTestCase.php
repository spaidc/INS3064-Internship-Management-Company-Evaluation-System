<?php

declare(strict_types=1);

namespace Tests;

use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Imports database/schema.sql into its own database and removes it afterwards.
 * The database in config/.env is never touched.
 */
abstract class SchemaTestCase extends TestCase
{
    protected const DATABASE = 'ims_m2_schema_test';

    protected static mysqli $db;

    public static function setUpBeforeClass(): void
    {
        self::$db = self::connect('');
        self::$db->query('DROP DATABASE IF EXISTS ' . self::DATABASE);
        self::$db->query('CREATE DATABASE ' . self::DATABASE . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        self::$db->select_db(self::DATABASE);
        self::$db->multi_query((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
        while (self::$db->more_results()) {
            self::$db->next_result();
        }
    }

    public static function tearDownAfterClass(): void
    {
        self::$db->query('DROP DATABASE IF EXISTS ' . self::DATABASE);
        self::$db->close();
    }

    protected static function connect(string $database = self::DATABASE): mysqli
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $config = require dirname(__DIR__) . '/config/database.php';
        $db = new mysqli($config['host'], $config['user'], $config['password'], $database, $config['port']);
        $db->set_charset('utf8mb4');
        // The same mode as in Database, plus a short wait so that a mistake cannot hang the tests.
        $db->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,"
            . "ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', innodb_lock_wait_timeout = 5");

        return $db;
    }

    /** @param array<string, int|string|null> $row */
    protected static function insert(string $table, array $row): int
    {
        $columns = implode(', ', array_keys($row));
        $marks = implode(', ', array_fill(0, count($row), '?'));
        self::$db->prepare("INSERT INTO $table ($columns) VALUES ($marks)")->execute(array_values($row));

        return (int) self::$db->insert_id;
    }

    /** @return list<string> the first column */
    protected static function column(string $sql): array
    {
        return array_column(self::$db->query($sql)->fetch_all(), 0);
    }

    /**
     * One valid row for every table. IDs: admin 1, students 2 and 3, lecturer 4, supervisor 5.
     * Student 2 has application 1 (APPROVED) with assignment 1; student 3 has nothing.
     */
    protected static function insertBaseRows(): void
    {
        $now = '2027-01-05 08:00:00';
        self::insert('companies', ['company_id' => 1, 'company_name' => 'C1', 'tax_code' => '0101', 'created_at' => $now]);
        self::insert('academic_programs', ['program_id' => 1, 'program_code' => 'P1', 'program_name' => 'Program 1']);
        self::insert('semesters', ['semester_id' => 1] + self::semester('S1'));
        foreach ([1 => 'ADMIN', 'STUDENT', 'STUDENT', 'LECTURER', 'COMPANY_SUPERVISOR'] as $id => $role) {
            self::insert('users', ['user_id' => $id] + self::user("u$id@example.test", $role));
        }
        foreach ([2, 3] as $id) {
            self::insert('student_profiles', [
                'student_id' => $id, 'student_code' => "SV$id", 'program_id' => 1, 'internship_eligible' => 1,
            ]);
        }
        self::insert('internship_positions', ['position_id' => 1] + self::position());
        self::insert('position_programs', ['position_id' => 1, 'program_id' => 1]);
        self::insert('company_semester_quotas', ['company_id' => 1, 'semester_id' => 1, 'max_interns' => 5]);
        self::insert('internship_applications', ['application_id' => 1] + self::application(2, 'APPROVED'));
        self::insert('internship_assignments', ['assignment_id' => 1] + self::assignment(1));
    }

    /** @return array<string, int|string|null> */
    protected static function user(string $email, string $role): array
    {
        return [
            'role' => $role, 'company_id' => $role === 'COMPANY_SUPERVISOR' ? 1 : null, 'full_name' => 'Test',
            'email' => $email, 'password_hash' => 'x', 'created_at' => '2027-01-05 08:00:00',
        ];
    }

    /** @return array<string, int|string|null> */
    protected static function semester(string $name): array
    {
        return [
            'semester_name' => $name, 'status' => 'ACTIVE',
            'registration_open_at' => '2027-01-01 00:00:00', 'registration_close_at' => '2027-01-31 00:00:00',
            'internship_start_date' => '2027-02-01', 'internship_end_date' => '2027-05-01',
            'company_weight' => '60', 'lecturer_weight' => '40', 'passing_score' => '50',
        ];
    }

    /** @return array<string, int|string|null> */
    protected static function position(): array
    {
        return [
            'company_id' => 1, 'semester_id' => 1, 'title' => 'Position', 'work_mode' => 'ONSITE', 'capacity' => 1,
            'application_deadline' => '2027-01-31 00:00:00', 'status' => 'OPEN', 'created_at' => '2027-01-05 08:00:00',
        ];
    }

    /** @return array<string, int|string|null> */
    protected static function application(int $studentId, string $status = 'PENDING', int $positionId = 1): array
    {
        return [
            'student_id' => $studentId, 'position_id' => $positionId, 'submitted_by' => $studentId,
            'status' => $status, 'applied_at' => '2027-01-05 08:00:00',
        ];
    }

    /** @return array<string, int|string|null> */
    protected static function proposal(int $studentId): array
    {
        return [
            'student_id' => $studentId, 'semester_id' => 1, 'proposed_company_name' => 'New', 'contact_name' => 'A',
            'contact_email' => 'a@example.test', 'position_title' => 'T', 'position_description' => 'D',
            'work_mode' => 'REMOTE', 'proposal_reason' => 'R', 'submitted_at' => '2027-01-05 08:00:00',
        ];
    }

    /** @return array<string, int|string|null> */
    protected static function assignment(int $applicationId): array
    {
        return [
            'application_id' => $applicationId, 'lecturer_id' => 4, 'company_supervisor_id' => 5,
            'actual_start_date' => '2027-02-01', 'assigned_at' => '2027-01-05 08:00:00',
        ];
    }
}
