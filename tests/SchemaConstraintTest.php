<?php

declare(strict_types=1);

namespace Tests;

use mysqli_sql_exception;

/** Every CHECK, UNIQUE, foreign key rule and index of spec 6.6, on the real schema. */
final class SchemaConstraintTest extends SchemaTestCase
{
    private const NOW = '2027-01-05 08:00:00';

    protected function setUp(): void
    {
        self::$db->begin_transaction();
        self::insertBaseRows();
    }

    protected function tearDown(): void
    {
        self::$db->rollback();
    }

    public function testTablesAndForeignKeys(): void
    {
        self::assertCount(18, self::column('SHOW TABLES'));

        $rules = self::column('SELECT CONCAT(CONSTRAINT_NAME, " ", DELETE_RULE)
            FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()');
        self::assertCount(32, $rules);
        self::assertSame(
            ['fk_position_programs_position_id CASCADE'],
            array_values(array_filter($rules, fn (string $rule): bool => !str_ends_with($rule, ' RESTRICT')))
        );
    }

    public function testIndexes(): void
    {
        $indexes = self::column("SELECT CONCAT(TABLE_NAME, '(', GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX), ')')
            FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() GROUP BY TABLE_NAME, INDEX_NAME");
        foreach ([
            'internship_positions(semester_id,status,application_deadline)',
            'internship_applications(student_id,status)',
            'internship_applications(position_id,status)',
            'company_proposals(student_id,semester_id,status)',
            'internship_assignments(lecturer_id,status)',
            'internship_assignments(company_supervisor_id,status)',
            'notifications(user_id,is_read,created_at)',
        ] as $index) {
            self::assertContains($index, $indexes);
        }
    }

    public function testEveryCheckRefusesWrongValues(): void
    {
        $cases = $this->checkCases();
        foreach ($cases as $constraint => $rows) {
            foreach ($rows as [$table, $row]) {
                $this->assertRefused(4025, $constraint, $table, $row);
            }
        }

        // A new CHECK in schema.sql must also get a case here.
        $this->assertSameNames(
            self::column("SELECT CONSTRAINT_NAME FROM information_schema.CHECK_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME LIKE 'ck\\_%'"),
            array_keys($cases)
        );
    }

    public function testEveryUniqueKeyRefusesDuplicates(): void
    {
        self::insert('company_proposals', ['approved_position_id' => 1] + self::proposal(2));
        $cases = [
            'uq_users_email' => ['users', self::user('U1@EXAMPLE.TEST', 'ADMIN')],
            'uq_academic_programs_code' => ['academic_programs', ['program_code' => 'P1', 'program_name' => 'Other']],
            'uq_student_profiles_code' => ['student_profiles',
                ['student_id' => 1, 'student_code' => 'SV2', 'program_id' => 1, 'internship_eligible' => 1]],
            'uq_companies_tax_code' => ['companies', ['company_name' => 'C2', 'tax_code' => '0101', 'created_at' => self::NOW]],
            'uq_company_proposals_position' => ['company_proposals', ['approved_position_id' => 1] + self::proposal(3)],
            'uq_internship_assignments_application' => ['internship_assignments', self::assignment(1)],
            'uq_weekly_journals_week' => ['weekly_journals', $this->journal()],
            'uq_notifications_dedupe' => ['notifications', $this->notification('journal_due:1:1')],
            'uq_semesters_name' => ['semesters', self::semester('S1')],
            'uq_company_evaluations_assignment' => ['company_evaluations', $this->evaluation()],
            'uq_lecturer_evaluations_assignment' => ['lecturer_evaluations', $this->evaluation()],
            'uq_final_grades_assignment' => ['final_grades', $this->grade()],
        ];
        foreach (['weekly_journals', 'notifications', 'company_evaluations', 'lecturer_evaluations', 'final_grades'] as $table) {
            self::insert($table, array_column($cases, 1, 0)[$table]);
        }
        foreach ($cases as $constraint => [$table, $row]) {
            $this->assertRefused(1062, $constraint, $table, $row);
        }

        $this->assertSameNames(
            self::column("SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND NON_UNIQUE = 0 AND INDEX_NAME <> 'PRIMARY'"),
            array_keys($cases)
        );
    }

    public function testCompositeKeysRefuseDuplicates(): void
    {
        $this->assertRefused(1062, 'PRIMARY', 'position_programs', ['position_id' => 1, 'program_id' => 1]);
        $this->assertRefused(1062, 'PRIMARY', 'company_semester_quotas',
            ['company_id' => 1, 'semester_id' => 1, 'max_interns' => 9]);
    }

    public function testAllowedValues(): void
    {
        // Two foreign companies without a tax code (test 23) and two event notifications.
        foreach (['C2', 'C3'] as $name) {
            self::insert('companies', ['company_name' => $name, 'tax_code' => null, 'created_at' => self::NOW]);
            self::insert('notifications', $this->notification(null));
        }
        self::insert('company_evaluations', ['score' => '100'] + $this->evaluation());
        self::insert('lecturer_evaluations', ['score' => null] + $this->evaluation());
        self::insert('weekly_journals', ['hours_worked' => '168'] + $this->journal());
        self::insert('weekly_journals', ['hours_worked' => null, 'week_number' => 2] + $this->journal());
        self::insert('internship_milestones', $this->milestone('DONE', self::NOW));
        self::insert('semesters', ['company_weight' => '100', 'lecturer_weight' => '0'] + self::semester('S2'));
        self::insert('company_semester_quotas', ['company_id' => 1, 'semester_id' => (int) self::$db->insert_id, 'max_interns' => 0]);
        // Admin registers for student 3 after the deadline (BR-24).
        self::insert('internship_applications', ['submitted_by' => 1, 'late_reason' => 'Late'] + self::application(3));
        self::$db->query("UPDATE internship_assignments SET status = 'CANCELLED', status_note = 'Reason'");

        self::assertSame(['2'], self::column('SELECT COUNT(*) FROM companies WHERE tax_code IS NULL'));
    }

    public function testStatusesOutsideTheListAreRefused(): void
    {
        $this->assertRefused(1265, 'status', 'internship_applications', self::application(3, 'FULL'));
        $this->assertRefused(1265, 'status', 'internship_positions', ['status' => 'FULL'] + self::position());
    }

    public function testDeletingRecords(): void
    {
        foreach ([
            'users WHERE user_id = 4', 'companies', 'academic_programs', 'semesters',
            'internship_positions', 'internship_applications', 'student_profiles WHERE student_id = 2',
        ] as $rows) {
            try {
                self::$db->query("DELETE FROM $rows");
                self::fail("Deleted: $rows");
            } catch (mysqli_sql_exception $e) {
                self::assertSame(1451, $e->getCode(), $rows);
            }
        }

        // The only CASCADE: a position without applications takes its program list with it.
        $id = self::insert('internship_positions', self::position());
        self::insert('position_programs', ['position_id' => $id, 'program_id' => 1]);
        self::$db->query("DELETE FROM internship_positions WHERE position_id = $id");
        self::assertSame(['1'], self::column('SELECT position_id FROM position_programs'));
    }

    /** @return array<string, list<array{string, array<string, int|string|null>}>> */
    private function checkCases(): array
    {
        $semester = self::semester('S2');
        $scores = fn (string $table, string $column, array $row): array => [
            [$table, [$column => '-1'] + $row], [$table, [$column => '100.01'] + $row],
        ];

        return [
            'ck_users_role' => [['users', self::user('a@example.test', 'admin')], ['users', self::user('a@example.test', 'GUEST')]],
            'ck_users_company' => [
                ['users', ['company_id' => null] + self::user('a@example.test', 'COMPANY_SUPERVISOR')],
                ['users', ['company_id' => 1] + self::user('a@example.test', 'LECTURER')],
            ],
            'ck_internship_positions_capacity' => [['internship_positions', ['capacity' => 0] + self::position()]],
            'ck_company_semester_quotas_max' => [
                ['company_semester_quotas', ['company_id' => 1, 'semester_id' => 1, 'max_interns' => -1]],
            ],
            'ck_internship_applications_late' => [['internship_applications', ['late_reason' => 'Late'] + self::application(3)]],
            'ck_internship_assignments_note' => [
                ['internship_assignments', ['status' => 'CANCELLED'] + self::assignment(1)],
                ['internship_assignments', ['status' => 'INCOMPLETE', 'status_note' => '  '] + self::assignment(1)],
            ],
            'ck_internship_milestones_done' => [
                ['internship_milestones', $this->milestone('DONE', null)],
                ['internship_milestones', $this->milestone('TODO', self::NOW)],
            ],
            'ck_weekly_journals_week' => [['weekly_journals', ['week_number' => 0] + $this->journal()]],
            'ck_weekly_journals_hours' => [
                ['weekly_journals', ['hours_worked' => '-1'] + $this->journal()],
                ['weekly_journals', ['hours_worked' => '168.01'] + $this->journal()],
            ],
            // The ranges are checked before the total, so the error names the range.
            'ck_semesters_company_weight' => [['semesters', ['company_weight' => '110', 'lecturer_weight' => '0'] + $semester]],
            'ck_semesters_lecturer_weight' => [['semesters', ['company_weight' => '0', 'lecturer_weight' => '110'] + $semester]],
            'ck_semesters_weight_total' => [['semesters', ['lecturer_weight' => '50'] + $semester]],
            'ck_semesters_registration' => [['semesters', ['registration_open_at' => $semester['registration_close_at']] + $semester]],
            'ck_semesters_internship' => [['semesters', ['internship_start_date' => $semester['internship_end_date']] + $semester]],
            'ck_company_evaluations_score' => $scores('company_evaluations', 'score', $this->evaluation()),
            'ck_lecturer_evaluations_score' => $scores('lecturer_evaluations', 'score', $this->evaluation()),
            'ck_final_grades_company' => $scores('final_grades', 'company_score', $this->grade()),
            'ck_final_grades_lecturer' => $scores('final_grades', 'lecturer_score', $this->grade()),
            'ck_final_grades_calculated' => $scores('final_grades', 'calculated_score', $this->grade()),
            'ck_final_grades_adjusted' => $scores('final_grades', 'adjusted_score', $this->grade()),
        ];
    }

    /** @param array<string, int|string|null> $row */
    private function assertRefused(int $code, string $name, string $table, array $row): void
    {
        try {
            self::insert($table, $row);
        } catch (mysqli_sql_exception $e) {
            self::assertSame($code, $e->getCode(), $e->getMessage());
            self::assertStringContainsString($name, $e->getMessage());
            return;
        }
        self::fail("$name accepted: " . json_encode($row));
    }

    /**
     * @param list<string> $expected
     * @param list<string> $actual
     */
    private function assertSameNames(array $expected, array $actual): void
    {
        sort($expected);
        sort($actual);
        self::assertSame($expected, $actual);
    }

    /** @return array<string, int|string|null> */
    private function milestone(string $status, ?string $completedAt): array
    {
        return ['assignment_id' => 1, 'title' => 'M', 'due_date' => '2027-03-01', 'status' => $status, 'completed_at' => $completedAt];
    }

    /** @return array<string, int|string|null> */
    private function journal(): array
    {
        return ['assignment_id' => 1, 'week_number' => 1, 'updated_at' => self::NOW];
    }

    /** @return array<string, int|string|null> */
    private function notification(?string $key): array
    {
        return [
            'user_id' => 2, 'title' => 'T', 'message' => 'M', 'notification_type' => 'REMINDER',
            'dedupe_key' => $key, 'created_at' => self::NOW,
        ];
    }

    /** @return array<string, int|string|null> */
    private function evaluation(): array
    {
        return ['assignment_id' => 1, 'evaluator_id' => 4, 'updated_at' => self::NOW];
    }

    /** @return array<string, int|string|null> */
    private function grade(): array
    {
        return [
            'assignment_id' => 1, 'company_score' => '82', 'lecturer_score' => '90', 'company_weight' => '60',
            'lecturer_weight' => '40', 'passing_score' => '50', 'journal_rate' => '100', 'min_journal_rate' => '80',
            'calculated_score' => '85.2', 'pass_status' => 'PASSED', 'calculated_at' => self::NOW,
        ];
    }
}
