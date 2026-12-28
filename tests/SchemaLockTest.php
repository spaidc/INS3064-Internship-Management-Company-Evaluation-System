<?php

declare(strict_types=1);

namespace Tests;

use Generator;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * The lock order of spec 5.4, with two real connections working at the same time:
 * student_profiles, company_semester_quotas, internship_positions, internship_applications,
 * and company_proposals last.
 *
 * Each operation is a generator: it yields one SQL statement and receives its rows. It returns
 * true to commit and false to roll back. They only copy the locks and checks of the real
 * services, which are tested through the API in M2-13.
 */
final class SchemaLockTest extends SchemaTestCase
{
    private const DEADLOCK = 1213;

    /** @var array{mysqli, mysqli} */
    private array $connections;

    protected function setUp(): void
    {
        $this->connections = [self::connect(), self::connect()];
    }

    protected function tearDown(): void
    {
        foreach ($this->connections as $connection) {
            $connection->close();
        }
    }

    /** Test 4, and why a normal SELECT is not enough. */
    public function testLastSeatOfAPosition(): void
    {
        $this->reset(quota: null);
        self::assertSame([true, true], $this->race($this->approve(1, 2, lockReads: false), $this->approve(2, 3, lockReads: false)));
        self::assertSame(2, $this->approved(), 'Normal SELECTs were expected to exceed the capacity');

        foreach (range(0, 6) as $lead) {
            $this->reset(quota: null);
            $results = $this->race($this->approve(1, 2), $this->approve(2, 3), $lead);
            sort($results);
            self::assertSame([false, true], $results, "Lead $lead");
            self::assertSame(1, $this->approved(), "Lead $lead");
        }
    }

    /** Two positions of one company, with one place left for the whole company. */
    public function testLastPlaceOfACompany(): void
    {
        foreach (range(0, 6) as $lead) {
            $this->reset(quota: 1, secondPosition: 2);
            $results = $this->race($this->approve(1, 2), $this->approve(2, 3), $lead);
            sort($results);
            self::assertSame([false, true], $results, "Lead $lead");
            self::assertSame(1, $this->approved(), "Lead $lead");
        }
    }

    /** Send, withdraw and approve a proposal, and approve an application, all for one student. */
    public function testProposalOperationsOfOneStudent(): void
    {
        $operations = [
            'send' => fn (): Generator => $this->sendProposal(2),
            'withdraw' => fn (): Generator => $this->withdrawProposal(1, 2),
            'approve proposal' => fn (): Generator => $this->approveProposal(1, 2),
            'approve application' => fn (): Generator => $this->approve(1, 2),
        ];
        foreach ($operations as $firstName => $first) {
            foreach ($operations as $secondName => $second) {
                foreach ([0, 1, 3, 6] as $lead) {
                    $case = "$firstName / $secondName, lead $lead";
                    // A proposal can only be approved while the student has no other application (BR-04).
                    $this->reset(quota: 5, proposal: true, applied: str_contains($case, 'approve application'));
                    $results = $this->race($first(), $second(), $lead);

                    foreach ($results as $result) {
                        self::assertContains($result, [true, false], $case);
                    }
                    if ($case !== "send / send, lead $lead") {
                        self::assertContains(true, $results, $case);
                    }
                    $approved = $this->approved();
                    $open = $this->openProposals();
                    self::assertLessThanOrEqual(1, $approved, $case);
                    self::assertLessThanOrEqual($approved === 1 ? 0 : 1, $open, $case);
                }
            }
        }
    }

    public function testOnlyOneOfTwoProposalsIsSent(): void
    {
        foreach (range(0, 3) as $lead) {
            $this->reset(quota: 5, applied: false);
            $results = $this->race($this->sendProposal(2), $this->sendProposal(2), $lead);
            sort($results);
            self::assertSame([false, true], $results, "Lead $lead");
            self::assertSame(1, $this->openProposals(), "Lead $lead");
        }
    }

    public function testLockingTheProposalFirstDeadlocks(): void
    {
        $this->reset(quota: 5, proposal: true);
        $results = $this->race($this->approve(1, 2), $this->withdrawProposal(1, 2, proposalFirst: true));
        self::assertContains(self::DEADLOCK, $results);
    }

    /**
     * Admin approves a proposal at an existing company while another Admin approves a normal
     * application there. The quota must be locked before the new position is inserted: counting
     * the company's applications also reads the new row.
     */
    public function testProposalAndApplicationAtOneCompany(): void
    {
        foreach (range(0, 6) as $lead) {
            foreach ([false, true] as $proposalStarts) {
                $this->reset(quota: 5, proposal: true, applied: false);
                $pair = [$this->approve(2, 3), $this->approveProposal(1, 2)];
                $results = $proposalStarts
                    ? $this->race($pair[1], $pair[0], $lead)
                    : $this->race($pair[0], $pair[1], $lead);
                self::assertSame([true, true], $results, "Lead $lead");
                self::assertSame(2, $this->approved(), "Lead $lead");
            }
        }

        $this->reset(quota: 5, proposal: true, applied: false);
        $results = $this->race($this->approveProposal(1, 2, quotaFirst: false), $this->approve(2, 3), 1);
        self::assertContains(self::DEADLOCK, $results);
    }

    /** Approves an application (BR-03) and withdraws the student's open proposal (BR-25). */
    private function approve(int $applicationId, int $studentId, bool $lockReads = true): Generator
    {
        $lock = $lockReads ? ' FOR UPDATE' : '';
        // Known before the transaction starts (spec 5.4).
        $positionId = (int) self::column(
            "SELECT position_id FROM internship_applications WHERE application_id = $applicationId"
        )[0];

        yield "SELECT student_id FROM student_profiles WHERE student_id = $studentId$lock";
        $quota = yield "SELECT max_interns FROM company_semester_quotas WHERE company_id = 1 AND semester_id = 1$lock";
        $position = yield "SELECT capacity FROM internship_positions WHERE position_id = $positionId FOR UPDATE";
        $used = yield "SELECT application_id FROM internship_applications
            WHERE position_id = $positionId AND status = 'APPROVED'$lock";
        if (count($used) >= $position[0]['capacity']) {
            return false;
        }
        if ($quota !== []) {
            $used = yield $this->companyApplications() . $lock;
            if (count($used) >= $quota[0]['max_interns']) {
                return false;
            }
        }
        $application = yield "SELECT status FROM internship_applications WHERE application_id = $applicationId$lock";
        if ($application[0]['status'] !== 'PENDING') {
            return false;
        }
        yield "UPDATE internship_applications SET status = 'APPROVED' WHERE application_id = $applicationId";
        foreach (yield $this->openProposalsOf($studentId) . $lock as $proposal) {
            yield "UPDATE company_proposals SET status = 'WITHDRAWN' WHERE proposal_id = {$proposal['proposal_id']}";
        }

        return true;
    }

    private function sendProposal(int $studentId): Generator
    {
        yield "SELECT student_id FROM student_profiles WHERE student_id = $studentId FOR UPDATE";
        $approved = yield "SELECT application_id FROM internship_applications
            WHERE student_id = $studentId AND status = 'APPROVED' FOR UPDATE";
        $open = yield $this->openProposalsOf($studentId) . ' FOR UPDATE';
        if ($approved !== [] || $open !== []) {
            return false;
        }
        $row = self::proposal($studentId);
        yield 'INSERT INTO company_proposals (' . implode(', ', array_keys($row)) . ")
            VALUES ('" . implode("', '", $row) . "')";

        return true;
    }

    private function withdrawProposal(int $proposalId, int $studentId, bool $proposalFirst = false): Generator
    {
        $student = "SELECT student_id FROM student_profiles WHERE student_id = $studentId FOR UPDATE";
        $select = "SELECT status FROM company_proposals WHERE proposal_id = $proposalId FOR UPDATE";
        if ($proposalFirst) {
            $proposal = yield $select;
            yield $student;
        } else {
            yield $student;
            $proposal = yield $select;
        }
        if (!in_array($proposal[0]['status'], ['PENDING', 'NEEDS_INFO'], true)) {
            return false;
        }
        yield "UPDATE company_proposals SET status = 'WITHDRAWN' WHERE proposal_id = $proposalId";

        return true;
    }

    /** Approves a proposal at company 1: a new position and an approved application (BR-15). */
    private function approveProposal(int $proposalId, int $studentId, bool $quotaFirst = true): Generator
    {
        $quotaSql = 'SELECT max_interns FROM company_semester_quotas WHERE company_id = 1 AND semester_id = 1 FOR UPDATE';

        yield "SELECT student_id FROM student_profiles WHERE student_id = $studentId FOR UPDATE";
        if ($quotaFirst) {
            yield $quotaSql;
        }
        yield "INSERT INTO internship_positions
            (company_id, semester_id, title, work_mode, capacity, application_deadline, status, created_at)
            VALUES (1, 1, 'New', 'REMOTE', 1, '2027-01-31', 'OPEN', '2027-01-05')";
        $positionId = (yield 'SELECT LAST_INSERT_ID() AS id')[0]['id'];
        yield "INSERT INTO position_programs (position_id, program_id) VALUES ($positionId, 1)";
        $quota = yield $quotaSql;
        yield "SELECT capacity FROM internship_positions WHERE position_id = $positionId FOR UPDATE";
        $used = yield $this->companyApplications() . ' FOR UPDATE';
        $current = yield "SELECT application_id FROM internship_applications
            WHERE student_id = $studentId AND status IN ('PENDING', 'APPROVED') FOR UPDATE";
        if (count($used) >= $quota[0]['max_interns'] || $current !== []) {
            return false;
        }
        yield "INSERT INTO internship_applications (student_id, position_id, submitted_by, status, applied_at)
            VALUES ($studentId, $positionId, $studentId, 'APPROVED', '2027-01-05')";
        $proposal = yield "SELECT status FROM company_proposals WHERE proposal_id = $proposalId FOR UPDATE";
        if ($proposal[0]['status'] !== 'PENDING') {
            return false;
        }
        yield "UPDATE company_proposals SET status = 'APPROVED', approved_position_id = $positionId
            WHERE proposal_id = $proposalId";

        return true;
    }

    /** STRAIGHT_JOIN: MariaDB reads positions first by itself once there is more data than in this test. */
    private function companyApplications(): string
    {
        return "SELECT STRAIGHT_JOIN a.application_id FROM internship_positions p
            JOIN internship_applications a ON a.position_id = p.position_id
            WHERE p.company_id = 1 AND p.semester_id = 1 AND a.status = 'APPROVED'";
    }

    private function openProposalsOf(int $studentId): string
    {
        return "SELECT proposal_id FROM company_proposals
            WHERE student_id = $studentId AND semester_id = 1 AND status IN ('PENDING', 'NEEDS_INFO')";
    }

    /**
     * Runs two operations in turns, one statement each. One that waits for a lock keeps waiting
     * while the other continues. $lead is how many statements the first runs before the second starts.
     *
     * @return array{bool|int, bool|int} true committed, false refused, or the MariaDB error code
     */
    private function race(Generator $first, Generator $second, int $lead = 0): array
    {
        $operations = [$first, $second];
        $results = [null, null];
        foreach ($operations as $i => $operation) {
            $this->connections[$i]->begin_transaction();
        }
        $this->connections[0]->query($first->current(), MYSQLI_ASYNC);
        $started = [true, false];

        $end = microtime(true) + 15;
        for ($turn = 0; in_array(null, $results, true); $turn++) {
            if (microtime(true) > $end) {
                throw new RuntimeException('The two operations did not finish.');
            }
            foreach ($operations as $i => $operation) {
                if ($results[$i] !== null) {
                    continue;
                }
                $connection = $this->connections[$i];
                if (!$started[$i]) {
                    if ($turn < $lead && $results[0] === null) {
                        continue;
                    }
                    $connection->query($operation->current(), MYSQLI_ASYNC);
                    $started[$i] = true;
                }
                $results[$i] = $this->step($connection, $operation);
            }
        }

        return $results;
    }

    /** Null while the operation is not finished. */
    private function step(mysqli $connection, Generator $operation): bool|int|null
    {
        $read = $error = $reject = [$connection];
        if (mysqli::poll($read, $error, $reject, 0, 30_000) === 0) {
            return null; // Waiting for a lock.
        }
        try {
            $result = $connection->reap_async_query();
            $operation->send($result === true ? [] : $result->fetch_all(MYSQLI_ASSOC));
        } catch (mysqli_sql_exception $e) {
            $connection->rollback();
            return $e->getCode();
        }
        if ($operation->valid()) {
            $connection->query($operation->current(), MYSQLI_ASYNC);
            return null;
        }
        $operation->getReturn() ? $connection->commit() : $connection->rollback();

        return $operation->getReturn();
    }

    /**
     * Students 2 and 3 each have a PENDING application (1 and 2); capacity is 1 per position.
     * With $applied false, student 2 has withdrawn application 1.
     */
    private function reset(?int $quota, int $secondPosition = 1, bool $proposal = false, bool $applied = true): void
    {
        self::$db->begin_transaction();
        foreach ([
            'internship_assignments', 'internship_applications', 'company_proposals', 'company_semester_quotas',
            'position_programs', 'internship_positions', 'student_profiles', 'users', 'companies',
            'academic_programs', 'semesters',
        ] as $table) {
            self::$db->query("DELETE FROM $table");
        }
        self::insertBaseRows();
        self::$db->query('DELETE FROM internship_assignments');
        self::$db->query('DELETE FROM internship_applications');
        self::insert('internship_positions', ['position_id' => 2] + self::position());
        self::insert('internship_applications', ['application_id' => 1] + self::application(2));
        self::insert('internship_applications', ['application_id' => 2] + self::application(3, 'PENDING', $secondPosition));
        self::$db->query($quota === null
            ? 'DELETE FROM company_semester_quotas'
            : "UPDATE company_semester_quotas SET max_interns = $quota");
        if (!$applied) {
            self::$db->query("UPDATE internship_applications SET status = 'WITHDRAWN' WHERE application_id = 1");
        }
        if ($proposal) {
            self::insert('company_proposals', ['proposal_id' => 1] + self::proposal(2));
        }
        self::$db->commit();
    }

    private function approved(): int
    {
        return (int) self::column("SELECT COUNT(*) FROM internship_applications WHERE status = 'APPROVED'")[0];
    }

    private function openProposals(): int
    {
        return count(self::column($this->openProposalsOf(2)));
    }
}
