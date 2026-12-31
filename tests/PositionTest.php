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
use App\Services\PositionService;

/** The positions API on the real schema (FR-06, FR-07, FR-26, BR-13). */
final class PositionTest extends SchemaTestCase
{
    private const INPUT = [
        'company_id' => 1, 'semester_id' => 1, 'title' => 'Lập trình PHP', 'description' => '', 'work_mode' => 'HYBRID',
        'capacity' => 2, 'application_deadline' => '2027-01-20T17:00', 'status' => 'OPEN', 'program_ids' => [1, 2],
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
        // Position 1: capacity 1, program 1, and student 2 is approved.
        self::insertBaseRows();
        self::insert('academic_programs', ['program_id' => 2, 'program_code' => 'P2', 'program_name' => 'Program 2']);
        self::insert('academic_programs', [
            'program_id' => 3, 'program_code' => 'P3', 'program_name' => 'Program 3', 'is_active' => 0,
        ]);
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
        $created = $this->send('POST', '/api/positions', self::INPUT);
        self::assertSame(201, $created->status, $created->body);
        $position = $created->payload['data'];
        self::assertSame('2027-01-20 17:00:00', $position['application_deadline']);
        self::assertSame('2027-01-10 08:00:00', $position['created_at']);
        self::assertNull($position['description']);
        self::assertSame(['P1', 'P2'], array_column($position['programs'], 'program_code'));

        $path = '/api/positions/' . $position['position_id'];
        $changed = $this->send('PUT', $path, ['title' => 'Mới', 'program_ids' => [2]] + self::INPUT);
        self::assertSame(200, $changed->status, $changed->body);
        $read = $this->send('GET', $path)->payload['data'];
        self::assertSame('Mới', $read['title']);
        self::assertSame(['P2'], array_column($read['programs'], 'program_code'));

        self::assertSame(200, $this->send('DELETE', $path)->status);
        foreach (['GET', 'DELETE'] as $method) {
            self::assertSame(404, $this->send($method, $path)->status);
        }
        self::assertSame(404, $this->send('PUT', $path, self::INPUT)->status);
        self::assertSame(['1'], array_map('strval', self::column('SELECT position_id FROM position_programs')));
    }

    public function testWrongInputIsRefused(): void
    {
        foreach ([
            'title' => ['', str_repeat('a', 201)],
            'capacity' => [0, -1, 'abc', 1.5],
            'work_mode' => ['onsite', ''],
            'status' => ['FULL', ''],
            'application_deadline' => ['2027-02-31T10:00', ''],
            'company_id' => [99, 'x'],
            'semester_id' => [99],
            'program_ids' => [[], [99], [3], ['x'], 'x'],
        ] as $field => $values) {
            foreach ($values as $value) {
                $response = $this->send('POST', '/api/positions', [$field => $value] + self::INPUT);
                $case = $field . ' = ' . json_encode($value);
                self::assertSame(422, $response->status, $case);
                self::assertSame([$field], array_keys((array) $response->payload['errors']), $case);
            }
        }
        self::assertCount(1, self::column('SELECT position_id FROM internship_positions'));
    }

    /** BR-13: a draft may have no program, but it cannot be opened like that. */
    public function testOpeningNeedsAProgram(): void
    {
        $draft = $this->send('POST', '/api/positions', ['status' => 'DRAFT', 'program_ids' => []] + self::INPUT);
        self::assertSame(201, $draft->status);
        $path = '/api/positions/' . $draft->payload['data']['position_id'];
        self::assertSame(422, $this->send('PUT', $path, ['program_ids' => []] + self::INPUT)->status);
        self::assertSame(200, $this->send('PUT', $path, self::INPUT)->status);
    }

    public function testInactiveCompanyAndClosedSemesterCannotOpen(): void
    {
        foreach ([
            ["UPDATE companies SET status = 'INACTIVE'", 'company_id'],
            ["UPDATE semesters SET status = 'CLOSED'", 'semester_id'],
        ] as [$sql, $field]) {
            $this->setUp();
            self::$db->query($sql);
            $refused = $this->send('POST', '/api/positions', self::INPUT);
            self::assertSame(409, $refused->status);
            self::assertObjectHasProperty($field, $refused->payload['errors']);
            self::assertSame(201, $this->send('POST', '/api/positions', ['status' => 'DRAFT'] + self::INPUT)->status);
            // The position that was already open can still be corrected.
            self::assertSame(200, $this->send('PUT', '/api/positions/1', self::INPUT)->status);
        }
    }

    public function testApplicationsLimitChanges(): void
    {
        self::insert('companies', ['company_id' => 2, 'company_name' => 'C2', 'created_at' => '2027-01-05 08:00:00']);
        self::insert('internship_applications', self::application(3, 'APPROVED'));
        foreach ([
            'capacity' => 1, 'company_id' => 2, 'program_ids' => [2],
        ] as $field => $value) {
            $response = $this->send('PUT', '/api/positions/1', [$field => $value] + self::INPUT);
            self::assertSame(409, $response->status, $field);
            self::assertSame([$field], array_keys((array) $response->payload['errors']));
        }
        self::assertSame(409, $this->send('DELETE', '/api/positions/1')->status);
        self::assertSame(200, $this->send('PUT', '/api/positions/1', self::INPUT)->status);
    }

    public function testPositionFromAProposalCannotBeDeleted(): void
    {
        $id = $this->send('POST', '/api/positions', self::INPUT)->payload['data']['position_id'];
        self::insert('company_proposals', ['status' => 'APPROVED', 'approved_position_id' => $id] + self::proposal(3));
        self::assertSame(409, $this->send('DELETE', "/api/positions/$id")->status);
    }

    public function testFiltersAndPaging(): void
    {
        self::insert('companies', ['company_id' => 2, 'company_name' => '100% Việt', 'created_at' => '2027-01-05 08:00:00']);
        $a = $this->create([]);
        $b = $this->create(['company_id' => 2, 'title' => 'Kế toán', 'work_mode' => 'REMOTE', 'program_ids' => [2]]);
        $c = $this->create(['status' => 'DRAFT', 'title' => 'Nháp', 'application_deadline' => '2027-01-09 08:00:00']);

        foreach ([
            [[], [$c, $b, $a, 1]],
            [['q' => 'php'], [$a]],
            [['q' => '100%'], [$b]],
            [['q' => '%'], [$b]],
            [['q' => '_'], []],
            [['program_id' => '1'], [$c, $a, 1]],
            [['company_id' => '2'], [$b]],
            [['semester_id' => '9'], []],
            [['status' => 'DRAFT'], [$c]],
            [['work_mode' => 'REMOTE', 'program_id' => '2'], [$b]],
            [['available' => '1'], [$b, $a]],
            [['per_page' => '2', 'page' => '2'], [$a, 1]],
        ] as [$query, $expected]) {
            $data = $this->send('GET', '/api/positions', query: $query)->payload['data'];
            self::assertSame($expected, array_column($data['items'], 'position_id'), json_encode($query));
            self::assertSame(isset($query['page']) ? 4 : count($expected), $data['total']);
        }
        foreach ([['page' => '0'], ['status' => 'open'], ['program_id' => 'x'], ['per_page' => '101']] as $query) {
            self::assertSame(422, $this->send('GET', '/api/positions', query: $query)->status);
        }
    }

    /** BR-03: the position itself is full, or its company is full for the semester. */
    public function testFullIsCalculated(): void
    {
        $id = $this->create([]);
        $full = fn (int $id): bool => $this->send('GET', "/api/positions/$id")->payload['data']['is_full'];
        self::assertTrue($full(1));
        self::assertFalse($full($id));
        self::$db->query('UPDATE company_semester_quotas SET max_interns = 1');
        self::assertTrue($full($id));
        self::$db->query('DELETE FROM company_semester_quotas');
        self::assertFalse($full($id));
    }

    public function testStudentsDoNotSeeDrafts(): void
    {
        $draft = $this->create(['status' => 'DRAFT']);
        $closed = $this->create(['status' => 'CLOSED']);
        $service = new PositionService();
        $student = new User(3, User::STUDENT, 'S', 's@example.test');

        $list = $service->search($student, ['status' => 'DRAFT']);
        self::assertSame([1], array_column($list['items'], 'position_id'));
        self::assertSame($closed, $service->get($student, $closed)['position_id']);
        try {
            $service->get($student, $draft);
            self::fail('No exception');
        } catch (HttpException $e) {
            self::assertSame(403, $e->status);
        }
        self::$db->query("UPDATE semesters SET status = 'DRAFT'");
        self::assertSame(0, $service->search($student, [])['total']);
    }

    /** BR-12: only Admin changes positions, only Admin and students read them. */
    public function testRoles(): void
    {
        foreach ([
            [User::ADMIN, 200, 201],
            [User::STUDENT, 200, 403],
            [User::LECTURER, 403, 403],
            [User::COMPANY_SUPERVISOR, 403, 403],
            [null, 401, 401],
        ] as [$role, $read, $write]) {
            $role === null ? Auth::actAs(null) : self::actAs($role);
            $case = $role ?? 'nobody';
            self::assertSame($read, $this->send('GET', '/api/positions')->status, $case);
            self::assertSame($read, $this->send('GET', '/api/positions/1')->status, $case);
            self::assertSame($write, $this->send('POST', '/api/positions', self::INPUT)->status, $case);
            if ($role !== User::ADMIN) {
                self::assertSame($write, $this->send('PUT', '/api/positions/1', self::INPUT)->status, $case);
                self::assertSame($write, $this->send('DELETE', '/api/positions/1')->status, $case);
            }
        }
        // Position 1 and the one Admin created.
        self::assertCount(2, self::column('SELECT position_id FROM internship_positions'));
    }

    /** @param array<string, mixed> $changes */
    private function create(array $changes): int
    {
        return $this->send('POST', '/api/positions', $changes + self::INPUT)->payload['data']['position_id'];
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
