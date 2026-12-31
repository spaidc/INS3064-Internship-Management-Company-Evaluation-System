<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Auth;
use App\Core\Clock;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Models\User;
use App\Services\ApplicationService;
use DateTimeImmutable;

/**
 * Registering for a position on the real schema (FR-08, FR-09, FR-12, FR-32;
 * BR-01, BR-02, BR-04, BR-13, BR-14, BR-24).
 */
final class ApplicationTest extends SchemaTestCase
{
    private static string $configured;

    private Router $router;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        $pdo = Database::getInstance()->pdo();
        self::$configured = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $pdo->exec('USE ' . self::DATABASE);
    }

    public static function tearDownAfterClass(): void
    {
        Database::getInstance()->pdo()->exec('USE `' . self::$configured . '`');
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        Clock::fix('2027-01-10 08:00:00');
        self::$db->query('SET foreign_key_checks = 0');
        foreach (self::column('SHOW TABLES') as $table) {
            self::$db->query("DELETE FROM $table");
        }
        self::$db->query('SET foreign_key_checks = 1');
        // Base: position 1 has capacity 1 and student 2 is already APPROVED, so it is full.
        self::insertBaseRows();
        self::insert('academic_programs', ['program_id' => 2, 'program_code' => 'P2', 'program_name' => 'Program 2']);
        // Position 2: capacity 2, open, deadline inside the window, accepts program 1.
        self::insert('internship_positions', [
            'position_id' => 2, 'company_id' => 1, 'semester_id' => 1, 'title' => 'Open', 'work_mode' => 'REMOTE',
            'capacity' => 2, 'application_deadline' => '2027-01-31 00:00:00', 'status' => 'OPEN',
            'created_at' => '2027-01-05 08:00:00',
        ]);
        self::insert('position_programs', ['position_id' => 2, 'program_id' => 1]);
        $this->router = new Router();
        (require dirname(__DIR__) . '/routes/api.php')($this->router);
    }

    protected function tearDown(): void
    {
        Clock::fix(null);
        Auth::actAs(null);
    }

    /** FR-09: a student registers; the application is PENDING with the student as submitter. */
    public function testStudentSubmits(): void
    {
        self::actAs(User::STUDENT, 3);
        $response = $this->send('POST', '/api/applications', ['position_id' => 2]);
        self::assertSame(201, $response->status);
        $data = $response->payload['data'];
        self::assertSame('PENDING', $data['status']);
        self::assertSame(3, $data['student_id']);
        self::assertSame(3, $data['submitted_by']);
        self::assertNull($data['late_reason']);
    }

    /** BR-13: the student's program must be accepted, Admin included. */
    public function testProgramMismatch(): void
    {
        self::$db->query('UPDATE student_profiles SET program_id = 2 WHERE student_id = 3');
        self::actAs(User::STUDENT, 3);
        $response = $this->send('POST', '/api/applications', ['position_id' => 2]);
        self::assertSame(409, $response->status);
        self::assertSame('PROGRAM_MISMATCH', $response->payload['errors']->position_id);
    }

    /** BR-01: an ineligible student is refused. */
    public function testNotEligible(): void
    {
        self::$db->query('UPDATE student_profiles SET internship_eligible = 0 WHERE student_id = 3');
        self::actAs(User::STUDENT, 3);
        $response = $this->send('POST', '/api/applications', ['position_id' => 2]);
        self::assertSame(409, $response->status);
        self::assertSame('NOT_ELIGIBLE', $response->payload['errors']->student_id);
    }

    /** FR-08: a full position is refused (student 2 already fills position 1). */
    public function testPositionFull(): void
    {
        self::$db->query('DELETE FROM internship_assignments');
        self::actAs(User::STUDENT, 3);
        $response = $this->send('POST', '/api/applications', ['position_id' => 1]);
        self::assertSame(409, $response->status);
        self::assertSame('FULL', $response->payload['errors']->position_id);
    }

    /** FR-08, BR-03: a company at its quota is refused even when the position has room. */
    public function testCompanyFull(): void
    {
        self::$db->query('UPDATE company_semester_quotas SET max_interns = 1 WHERE company_id = 1');
        self::actAs(User::STUDENT, 3);
        $response = $this->send('POST', '/api/applications', ['position_id' => 2]);
        self::assertSame(409, $response->status);
        self::assertSame('COMPANY_FULL', $response->payload['errors']->position_id);
    }

    /** BR-04: a student with an open application in the semester cannot register again. */
    public function testDuplicate(): void
    {
        self::insert('internship_applications', ['application_id' => 2] + self::application(3, 'PENDING', 2));
        self::actAs(User::STUDENT, 3);
        $response = $this->send('POST', '/api/applications', ['position_id' => 2]);
        self::assertSame(409, $response->status);
        self::assertSame('DUPLICATE', $response->payload['errors']->student_id);
        // A withdrawn application does not block a new one.
        self::$db->query("UPDATE internship_applications SET status = 'WITHDRAWN' WHERE application_id = 2");
        self::assertSame(201, $this->send('POST', '/api/applications', ['position_id' => 2])->status);
    }

    /** BR-02, FR-12: a student cannot register after the registration period. */
    public function testStudentOutsideWindow(): void
    {
        Clock::fix('2027-02-10 08:00:00');
        self::actAs(User::STUDENT, 3);
        $response = $this->send('POST', '/api/applications', ['position_id' => 2]);
        self::assertSame(409, $response->status);
        self::assertSame('REGISTRATION_CLOSED', $response->payload['errors']->position_id);
    }

    /** FR-32, BR-14: the school registers a student inside the window with no reason needed. */
    public function testAdminRegistersInWindow(): void
    {
        self::actAs(User::ADMIN, 1);
        $response = $this->send('POST', '/api/applications', ['student_id' => 3, 'position_id' => 2]);
        self::assertSame(201, $response->status);
        self::assertSame(1, $response->payload['data']['submitted_by']);
        self::assertSame(3, $response->payload['data']['student_id']);
    }

    /** BR-24: a late registration by the school needs a reason and a still-active semester. */
    public function testAdminLateRegistration(): void
    {
        Clock::fix('2027-02-10 08:00:00');
        self::actAs(User::ADMIN, 1);

        $noReason = $this->send('POST', '/api/applications', ['student_id' => 3, 'position_id' => 2]);
        self::assertSame(422, $noReason->status);
        self::assertSame('REQUIRED', $noReason->payload['errors']->late_reason);

        $ok = $this->send('POST', '/api/applications', [
            'student_id' => 3, 'position_id' => 2, 'late_reason' => 'Bị từ chối muộn',
        ]);
        self::assertSame(201, $ok->status);
        self::assertSame('Bị từ chối muộn', $ok->payload['data']['late_reason']);
    }

    /** BR-24: no late registration once the internship has ended. */
    public function testAdminLateAfterSemesterEnd(): void
    {
        Clock::fix('2027-06-10 08:00:00');
        self::actAs(User::ADMIN, 1);
        $response = $this->send('POST', '/api/applications', [
            'student_id' => 3, 'position_id' => 2, 'late_reason' => 'Quá muộn',
        ]);
        self::assertSame(409, $response->status);
        self::assertSame('CLOSED', $response->payload['errors']->semester_id);
    }

    /** BR-15: createApproved saves an APPROVED application and checks the period at submitted_at. */
    public function testCreateApproved(): void
    {
        self::actAs(User::ADMIN, 1);
        $service = new ApplicationService();
        $id = $service->createApproved(3, 2, 1, new DateTimeImmutable('2027-01-05 08:00:00'));
        $row = $service->get(new User(1, User::ADMIN, 'A', 'a@example.test'), $id);
        self::assertSame('APPROVED', $row['status']);
        self::assertSame(3, $row['submitted_by']);
        self::assertSame(1, $row['reviewed_by']);

        // Even past the close date, because the proposal was submitted inside the window.
        Clock::fix('2027-02-10 08:00:00');
        self::$db->query("UPDATE internship_applications SET status = 'WITHDRAWN'");
        $late = $service->createApproved(3, 2, 1, new DateTimeImmutable('2027-01-05 08:00:00'));
        self::assertSame('APPROVED', $service->get(new User(1, User::ADMIN, 'A', 'a@example.test'), $late)['status']);
    }

    /** BR-12: a student sees only their own application; roles are enforced on every route. */
    public function testRolesAndOwnership(): void
    {
        self::actAs(User::STUDENT, 2);
        self::assertSame(200, $this->send('GET', '/api/applications/1')->status);
        self::actAs(User::STUDENT, 3);
        self::assertSame(403, $this->send('GET', '/api/applications/1')->status);

        foreach ([
            [User::LECTURER, 4, 403],
            [User::COMPANY_SUPERVISOR, 5, 403],
            [null, 0, 401],
        ] as [$role, $id, $status]) {
            $role === null ? Auth::actAs(null) : self::actAs($role, $id);
            self::assertSame($status, $this->send('POST', '/api/applications', ['position_id' => 2])->status);
            self::assertSame($status, $this->send('GET', '/api/applications')->status);
        }
    }

    private static function actAs(string $role, int $id): void
    {
        Auth::actAs(new User($id, $role, 'U', "u$id@example.test", $role === User::COMPANY_SUPERVISOR ? 1 : null));
    }

    /** @param array<string, mixed> $body */
    private function send(string $method, string $path, array $body = []): Response
    {
        return (new App($this->router))->handle(new Request(
            $method,
            $path,
            [],
            body: (string) json_encode($body),
            headers: ['content-type' => 'application/json', 'x-csrf-token' => Csrf::token()]
        ));
    }
}
