<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Auth;
use App\Core\Clock;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Models\User;
use App\Services\SemesterService;
use DateTimeImmutable;

/** Semesters API on the real schema (FR-04, FR-20, BR-11, BR-12). */
final class SemesterTest extends SchemaTestCase
{
    private const INPUT = [
        'semester_name' => 'HK2 2026-2027',
        'registration_open_at' => '2027-06-01T08:00',
        'registration_close_at' => '2027-06-15T17:00',
        'internship_start_date' => '2027-07-01',
        'internship_end_date' => '2027-09-30',
        'company_weight' => '60',
        'lecturer_weight' => '40',
        'passing_score' => '50',
    ];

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
        self::actAs(User::ADMIN);
        self::$db->query('SET foreign_key_checks = 0');
        foreach (self::column('SHOW TABLES') as $table) {
            self::$db->query("DELETE FROM $table");
        }
        self::$db->query('SET foreign_key_checks = 1');
        // Semester 1 (ACTIVE) is referenced by position 1, quota 1, and assignment 1 (ACTIVE).
        self::insertBaseRows();
        $this->router = new Router();
        (require dirname(__DIR__) . '/routes/api.php')($this->router);
    }

    protected function tearDown(): void
    {
        Clock::fix(null);
        Auth::actAs(null);
    }

    public function testCreateReadUpdateDelete(): void
    {
        $created = $this->send('POST', '/api/semesters', self::INPUT);
        self::assertSame(201, $created->status, $created->body);
        $semester = $created->payload['data'];
        self::assertSame('HK2 2026-2027', $semester['semester_name']);
        self::assertSame('2027-06-01 08:00:00', $semester['registration_open_at']);
        self::assertSame('60.00', $semester['company_weight']);
        self::assertSame('40.00', $semester['lecturer_weight']);
        self::assertSame('50.00', $semester['passing_score']);
        self::assertSame(3, $semester['journal_grace_days']);
        self::assertSame(7, $semester['journal_late_days']);
        self::assertSame(14, $semester['stale_after_days']);
        self::assertSame(7, $semester['revision_due_days']);
        self::assertSame(2, $semester['risk_missing_journals']);
        self::assertSame('80.00', $semester['min_journal_rate']);
        self::assertSame(14, $semester['evaluation_due_days']);
        self::assertSame('DRAFT', $semester['status']);
        self::assertSame('DRAFT', $semester['phase']);

        $path = '/api/semesters/' . $semester['semester_id'];
        $updated = $this->send('PUT', $path, [
            'semester_name' => 'HK2 2026-2027 (Updated)',
            'company_weight' => '33.33',
            'lecturer_weight' => '66.67',
            'journal_grace_days' => 5,
            'status' => 'ACTIVE',
        ] + self::INPUT);
        self::assertSame(200, $updated->status, $updated->body);
        $read = $this->send('GET', $path)->payload['data'];
        self::assertSame('HK2 2026-2027 (Updated)', $read['semester_name']);
        self::assertSame('33.33', $read['company_weight']);
        self::assertSame('66.67', $read['lecturer_weight']);
        self::assertSame(5, $read['journal_grace_days']);
        self::assertSame('ACTIVE', $read['status']);
        self::assertSame('BEFORE_REGISTRATION', $read['phase']);

        self::assertSame(200, $this->send('DELETE', $path)->status);
        self::assertSame(404, $this->send('GET', $path)->status);
        self::assertSame(404, $this->send('PUT', $path, ['status' => 'ACTIVE'] + self::INPUT)->status);
        self::assertSame(404, $this->send('DELETE', $path)->status);
    }

    public function testWrongInputDatesWeightsAndLimitsAreRefused(): void
    {
        $invalidCases = [
            ['semester_name' => ''],
            ['semester_name' => str_repeat('a', 101)],
            ['registration_open_at' => '2027-02-31T10:00'],
            ['registration_close_at' => '2027-06-01T08:00'],
            ['registration_close_at' => '2027-05-31T23:59'],
            ['internship_end_date' => '2027-07-01'],
            ['internship_end_date' => '2027-06-30'],
            ['company_weight' => '60', 'lecturer_weight' => '50'],
            ['company_weight' => '60', 'lecturer_weight' => '30'],
            ['company_weight' => '-1', 'lecturer_weight' => '101'],
            ['passing_score' => '101'],
            ['journal_grace_days' => -1],
            ['journal_grace_days' => 61],
            ['stale_after_days' => 0],
            ['risk_missing_journals' => 53],
            ['min_journal_rate' => '120'],
            ['evaluation_due_days' => 0],
            ['status' => 'CLOSED'],
            ['status' => 'INVALID'],
        ];

        foreach ($invalidCases as $override) {
            $response = $this->send('POST', '/api/semesters', $override + self::INPUT);
            self::assertSame(422, $response->status, json_encode($override));
        }

        // Exact hundredths boundary: 33.33 + 66.67 = 100.00
        $fractional = $this->send('POST', '/api/semesters', [
            'semester_name' => 'HK Fraction',
            'company_weight' => '33.33',
            'lecturer_weight' => '66.67',
        ] + self::INPUT);
        self::assertSame(201, $fractional->status, $fractional->body);
    }

    public function testDuplicateSemesterNameReturns409(): void
    {
        $first = $this->send('POST', '/api/semesters', self::INPUT);
        self::assertSame(201, $first->status);

        $dup = $this->send('POST', '/api/semesters', self::INPUT);
        self::assertSame(409, $dup->status);
        self::assertObjectHasProperty('semester_name', $dup->payload['errors']);
    }

    public function testStatusTransitions(): void
    {
        $id = $this->send('POST', '/api/semesters', self::INPUT)->payload['data']['semester_id'];
        $path = "/api/semesters/$id";

        // DRAFT -> CLOSED is disallowed
        $refused = $this->send('PUT', $path, ['status' => 'CLOSED'] + self::INPUT);
        self::assertSame(409, $refused->status);
        self::assertObjectHasProperty('status', $refused->payload['errors']);

        // DRAFT -> ACTIVE allowed
        self::assertSame(200, $this->send('PUT', $path, ['status' => 'ACTIVE'] + self::INPUT)->status);

        // ACTIVE -> DRAFT is disallowed
        $refused = $this->send('PUT', $path, ['status' => 'DRAFT'] + self::INPUT);
        self::assertSame(409, $refused->status);

        // ACTIVE -> CLOSED allowed
        self::assertSame(200, $this->send('PUT', $path, ['status' => 'CLOSED'] + self::INPUT)->status);

        // CLOSED -> ACTIVE is disallowed
        $refused = $this->send('PUT', $path, ['status' => 'ACTIVE'] + self::INPUT);
        self::assertSame(409, $refused->status);
    }

    public function testDeleteReferencedOrClosedSemesterReturns409(): void
    {
        // Semester 1 has position 1 & quota 1 referencing it
        $refused = $this->send('DELETE', '/api/semesters/1');
        self::assertSame(409, $refused->status);
        self::assertObjectHasProperty('semester_id', $refused->payload['errors']);

        // Unused CLOSED semester cannot be deleted
        $id = $this->send('POST', '/api/semesters', ['status' => 'ACTIVE'] + self::INPUT)->payload['data']['semester_id'];
        self::assertSame(200, $this->send('PUT', "/api/semesters/$id", ['status' => 'CLOSED'] + self::INPUT)->status);
        $closedRefused = $this->send('DELETE', "/api/semesters/$id");
        self::assertSame(409, $closedRefused->status);
        self::assertObjectHasProperty('status', $closedRefused->payload['errors']);
    }

    /** Section 9, gap 4: closing is blocked while students are still ACTIVE in the semester. */
    public function testClosingBlockedWhileActiveAssignmentsExist(): void
    {
        $activeRes = $this->send('GET', '/api/semesters/1/active-assignments');
        self::assertSame(200, $activeRes->status, $activeRes->body);
        self::assertSame(1, $activeRes->payload['data']['count']);
        self::assertSame(1, $activeRes->payload['data']['items'][0]['assignment_id']);
        self::assertSame('SV2', $activeRes->payload['data']['items'][0]['student_code']);

        // Non-admin roles cannot read the admin closing checklist endpoint
        foreach ([User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR] as $role) {
            self::actAs($role);
            self::assertSame(403, $this->send('GET', '/api/semesters/1/active-assignments')->status, $role);
        }
        self::actAs(User::ADMIN);

        $blocked = $this->send('PUT', '/api/semesters/1', ['status' => 'CLOSED'] + self::INPUT);
        self::assertSame(409, $blocked->status, $blocked->body);
        self::assertSame('ACTIVE_ASSIGNMENTS', $blocked->payload['errors']->status);
        self::assertStringContainsString('SV2', $blocked->payload['message']);

        // Once all assignments leave ACTIVE, closing succeeds
        self::$db->query("UPDATE internship_assignments SET status = 'COMPLETED' WHERE assignment_id = 1");
        $closed = $this->send('PUT', '/api/semesters/1', ['status' => 'CLOSED'] + self::INPUT);
        self::assertSame(200, $closed->status, $closed->body);
        self::assertSame('CLOSED', $closed->payload['data']['status']);
    }

    public function testSemestersWebRoute(): void
    {
        $webRouter = new Router();
        (require dirname(__DIR__) . '/routes/web.php')($webRouter);

        self::actAs(User::ADMIN);
        $page = (new App($webRouter))->handle(new Request('GET', '/semesters'));
        self::assertSame(200, $page->status);
        self::assertStringContainsString('semesters.js', $page->body);

        self::actAs(User::STUDENT);
        self::assertSame(403, (new App($webRouter))->handle(new Request('GET', '/semesters'))->status);

        Auth::actAs(null);
        $guest = (new App($webRouter))->handle(new Request('GET', '/semesters'));
        self::assertSame(302, $guest->status);
    }

    public function testFiltersPagingAndPhase(): void
    {
        $draft = $this->send('POST', '/api/semesters', [
            'semester_name' => '100% Draft_Test',
            'status' => 'DRAFT',
        ] + self::INPUT)->payload['data']['semester_id'];

        $list = $this->send('GET', '/api/semesters', query: ['q' => '100%'])->payload['data'];
        self::assertSame([$draft], array_column($list['items'], 'semester_id'));
        self::assertSame(1, $list['total']);

        $underscore = $this->send('GET', '/api/semesters', query: ['q' => '_'])->payload['data'];
        self::assertSame([$draft], array_column($underscore['items'], 'semester_id'));

        $paged = $this->send('GET', '/api/semesters', query: ['per_page' => '1', 'page' => '2'])->payload['data'];
        self::assertCount(1, $paged['items']);
        self::assertSame(2, $paged['total']);

        $base = self::semester('S');
        self::assertSame('DRAFT', SemesterService::computePhase(['status' => 'DRAFT'] + $base, new DateTimeImmutable('2027-01-10 08:00:00')));
        self::assertSame('BEFORE_REGISTRATION', SemesterService::computePhase($base, new DateTimeImmutable('2026-12-31 23:59:59')));
        self::assertSame('REGISTRATION_OPEN', SemesterService::computePhase($base, new DateTimeImmutable('2027-01-10 08:00:00')));
        self::assertSame('BEFORE_INTERNSHIP', SemesterService::computePhase($base, new DateTimeImmutable('2027-01-31 12:00:00')));
        self::assertSame('IN_PROGRESS', SemesterService::computePhase($base, new DateTimeImmutable('2027-03-01 08:00:00')));
        self::assertSame('ENDED', SemesterService::computePhase($base, new DateTimeImmutable('2027-05-02 00:00:00')));
        self::assertSame('CLOSED', SemesterService::computePhase(['status' => 'CLOSED'] + $base, new DateTimeImmutable('2027-01-10 08:00:00')));
    }

    public function testRolesAndDraftVisibility(): void
    {
        $draftId = $this->send('POST', '/api/semesters', self::INPUT)->payload['data']['semester_id'];

        foreach ([
            [User::ADMIN, 200, 200, 201],
            [User::STUDENT, 200, 403, 403],
            [User::LECTURER, 200, 403, 403],
            [User::COMPANY_SUPERVISOR, 200, 403, 403],
            [null, 401, 401, 401],
        ] as [$role, $listStatus, $draftStatus, $writeStatus]) {
            $role === null ? Auth::actAs(null) : self::actAs($role);
            $case = $role ?? 'nobody';

            $list = $this->send('GET', '/api/semesters');
            self::assertSame($listStatus, $list->status, $case);
            if ($role !== null && $role !== User::ADMIN) {
                self::assertSame([1], array_column($list->payload['data']['items'], 'semester_id'), $case);
                $draftFilter = $this->send('GET', '/api/semesters', query: ['status' => 'DRAFT'])->payload['data'];
                self::assertSame(0, $draftFilter['total'], $case);
            }

            self::assertSame($draftStatus, $this->send('GET', "/api/semesters/$draftId")->status, $case);
            self::assertSame($writeStatus, $this->send('POST', '/api/semesters', ['semester_name' => "Role $case"] + self::INPUT)->status, $case);
            if ($role !== User::ADMIN) {
                self::assertSame($writeStatus, $this->send('PUT', '/api/semesters/1', ['status' => 'ACTIVE'] + self::INPUT)->status, $case);
                self::assertSame($writeStatus, $this->send('DELETE', "/api/semesters/$draftId")->status, $case);
            }
        }
    }

    private static function actAs(string $role): void
    {
        Auth::actAs(new User(1, $role, 'U', 'u@example.test', $role === User::COMPANY_SUPERVISOR ? 1 : null));
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $query
     */
    private function send(string $method, string $path, array $body = [], array $query = []): Response
    {
        return (new App($this->router))->handle(new Request(
            $method,
            $path,
            $query,
            body: (string) json_encode($body),
            headers: ['content-type' => 'application/json', 'x-csrf-token' => Csrf::token()]
        ));
    }
}
