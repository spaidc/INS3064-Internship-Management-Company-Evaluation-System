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
use App\Repositories\AssignmentRepository;
use App\Services\AssignmentService;
use App\Services\QuotaService;
use PDOException;
use RuntimeException;

/** Company quotas (FR-29, BR-03) and the assignment contracts for M3 and M4, on the real schema. */
final class QuotaTest extends SchemaTestCase
{
    private const PATH = '/api/quotas/1/1';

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
        // Company 1 has a quota of 5 in semester 1; student 2 is approved there with assignment 1.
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
        self::insert('semesters', ['semester_id' => 2] + self::semester('S2'));
        $input = ['company_id' => 1, 'semester_id' => 2, 'max_interns' => 3, 'note' => ' Ghi chú '];
        $created = $this->send('POST', '/api/quotas', $input);
        self::assertSame(201, $created->status, $created->body);
        self::assertSame([
            'company_id' => 1, 'company_name' => 'C1', 'semester_id' => 2, 'semester_name' => 'S2',
            'max_interns' => 3, 'note' => 'Ghi chú', 'approved_count' => 0,
        ], $created->payload['data']);

        $again = $this->send('POST', '/api/quotas', $input);
        self::assertSame(409, $again->status);
        self::assertSame(['semester_id' => 'DUPLICATE'], (array) $again->payload['errors']);

        $path = '/api/quotas/1/2';
        self::assertSame(200, $this->send('PUT', $path, ['max_interns' => 0, 'note' => ''])->status);
        $read = $this->send('GET', $path)->payload['data'];
        self::assertSame([0, null], [$read['max_interns'], $read['note']]);

        self::assertSame(200, $this->send('DELETE', $path)->status);
        self::assertSame(404, $this->send('GET', $path)->status);
        self::assertSame(404, $this->send('DELETE', $path)->status);
        self::assertSame(404, $this->send('PUT', $path, ['max_interns' => 1])->status);
        self::assertSame(200, $this->send('GET', self::PATH)->status);
    }

    public function testWrongInputIsRefused(): void
    {
        self::insert('semesters', ['semester_id' => 2] + self::semester('S2'));
        foreach ([
            'company_id' => ['', 99, 'x'],
            'semester_id' => ['', 99],
            'max_interns' => ['', -1, 1.5, 'abc', 10001],
            'note' => [str_repeat('a', 256)],
        ] as $field => $values) {
            foreach ($values as $value) {
                $response = $this->send('POST', '/api/quotas', [$field => $value]
                    + ['company_id' => 1, 'semester_id' => 2, 'max_interns' => 3]);
                $case = $field . ' = ' . json_encode($value);
                self::assertSame(422, $response->status, $case);
                self::assertSame([$field], array_keys((array) $response->payload['errors']), $case);
            }
        }
        self::assertSame(422, $this->send('PUT', self::PATH, ['max_interns' => -1])->status);
        self::assertSame(['5'], array_map('strval', self::column('SELECT max_interns FROM company_semester_quotas')));
    }

    public function testLimitCannotGoBelowTheApprovedNumber(): void
    {
        // A second approval in another position of the company; the rest must not be counted.
        self::insert('internship_positions', ['position_id' => 2] + self::position());
        self::insert('internship_applications', self::application(3, 'APPROVED', 2));
        self::insert('internship_applications', self::application(3, 'CANCELLED', 2));
        self::insert('semesters', ['semester_id' => 2] + self::semester('S2'));
        self::insert('internship_positions', ['position_id' => 3, 'semester_id' => 2] + self::position());
        self::insert('internship_applications', self::application(2, 'APPROVED', 3));

        $refused = $this->send('PUT', self::PATH, ['max_interns' => 1]);
        self::assertSame(409, $refused->status);
        self::assertSame(['max_interns' => 'BELOW_APPROVED'], (array) $refused->payload['errors']);
        self::assertSame(200, $this->send('PUT', self::PATH, ['max_interns' => 2])->status);
        self::assertSame(2, $this->send('GET', self::PATH)->payload['data']['approved_count']);

        // A new quota follows the same rule, and a refused one is not saved.
        self::assertSame(200, $this->send('DELETE', self::PATH)->status);
        $input = ['company_id' => 1, 'semester_id' => 1];
        self::assertSame(409, $this->send('POST', '/api/quotas', $input + ['max_interns' => 1])->status);
        self::assertSame(404, $this->send('GET', self::PATH)->status);
        self::assertSame(201, $this->send('POST', '/api/quotas', $input + ['max_interns' => 2])->status);
    }

    /** An approval that already read the quota, or saw that there is none, finishes first. */
    public function testChangesWaitForAnOpenApproval(): void
    {
        $pdo = Database::getInstance()->pdo();
        $wait = (int) $pdo->query('SELECT @@innodb_lock_wait_timeout')->fetchColumn();
        $pdo->exec('SET SESSION innodb_lock_wait_timeout = 1');
        $approval = self::connect();
        try {
            foreach (['update', 'create'] as $change) {
                if ($change === 'create') {
                    self::$db->query('DELETE FROM company_semester_quotas');
                }
                $approval->begin_transaction();
                $approval->query('SELECT * FROM company_semester_quotas
                    WHERE company_id = 1 AND semester_id = 1 FOR UPDATE')->fetch_all();
                try {
                    $change === 'update'
                        ? (new QuotaService())->update(1, 1, ['max_interns' => 1])
                        : (new QuotaService())->create(['company_id' => 1, 'semester_id' => 1, 'max_interns' => 1]);
                    self::fail("$change did not wait");
                } catch (PDOException $e) {
                    self::assertSame(1205, $e->errorInfo[1], $change);
                } finally {
                    $approval->rollback();
                }
            }
        } finally {
            $approval->close();
            $pdo->exec("SET SESSION innodb_lock_wait_timeout = $wait");
        }
    }

    /** BR-12: quotas are for Admin only. */
    public function testRoles(): void
    {
        $input = ['company_id' => 1, 'semester_id' => 1, 'max_interns' => 9];
        foreach ([User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR, null] as $role) {
            $role === null ? Auth::actAs(null) : self::actAs($role);
            foreach ([
                ['GET', '/api/quotas'], ['POST', '/api/quotas'],
                ['GET', self::PATH], ['PUT', self::PATH], ['DELETE', self::PATH],
            ] as [$method, $path]) {
                self::assertSame(
                    $role === null ? 401 : 403,
                    $this->send($method, $path, $input)->status,
                    ($role ?? 'nobody') . " $method $path"
                );
            }
        }
        self::assertSame([5], array_map('intval', self::column('SELECT max_interns FROM company_semester_quotas')));
    }

    public function testFiltersAndPaging(): void
    {
        self::insert('companies', ['company_id' => 2, 'company_name' => 'C2', 'created_at' => '2027-01-05 08:00:00']);
        self::insert('semesters', ['semester_id' => 2, 'internship_start_date' => '2027-03-01'] + self::semester('S2'));
        foreach ([[2, 1], [1, 2]] as [$company, $semester]) {
            self::insert('company_semester_quotas', [
                'company_id' => $company, 'semester_id' => $semester, 'max_interns' => 1,
            ]);
        }
        foreach ([
            [[], [[1, 2], [1, 1], [2, 1]], 3],
            [['company_id' => '1'], [[1, 2], [1, 1]], 2],
            [['semester_id' => '1'], [[1, 1], [2, 1]], 2],
            [['company_id' => '2', 'semester_id' => '2'], [], 0],
            [['page' => '2', 'per_page' => '2'], [[2, 1]], 3],
        ] as [$query, $expected, $total]) {
            $data = $this->send('GET', '/api/quotas', query: $query)->payload['data'];
            $found = array_map(fn (array $row): array => [$row['company_id'], $row['semester_id']], $data['items']);
            self::assertSame($expected, $found, json_encode($query));
            self::assertSame($total, $data['total']);
        }
        self::assertSame(422, $this->send('GET', '/api/quotas', query: ['company_id' => 'x'])->status);
    }

    /** BR-12, test 13: 404 for an unknown assignment and 403 for someone else's. */
    public function testFindForUser(): void
    {
        $user = fn (int $id, string $role, ?int $company = null): User => new User($id, $role, 'U', 'u@example.test', $company);
        $find = function (User $user, int $id = 1): int|array {
            try {
                return (new AssignmentRepository())->findForUser($user, $id);
            } catch (HttpException $e) {
                return $e->status;
            }
        };

        $assignment = $find($user(1, User::ADMIN));
        self::assertSame(
            [1, 1, 2, 1, 1, 1, 4, 5, 'ACTIVE'],
            array_map(fn (string $column): int|string => $assignment[$column], [
                'assignment_id', 'application_id', 'student_id', 'position_id', 'company_id', 'semester_id',
                'lecturer_id', 'company_supervisor_id', 'status',
            ])
        );
        foreach ([
            $user(2, User::STUDENT), $user(4, User::LECTURER), $user(5, User::COMPANY_SUPERVISOR, 1),
        ] as $allowed) {
            self::assertSame($assignment, $find($allowed), $allowed->role);
        }
        foreach ([
            $user(3, User::STUDENT), $user(6, User::LECTURER), $user(6, User::COMPANY_SUPERVISOR, 1),
            // The right ID with the wrong role or company gives nothing.
            $user(4, User::STUDENT), $user(2, User::LECTURER), $user(5, User::COMPANY_SUPERVISOR, 2),
        ] as $refused) {
            self::assertSame(403, $find($refused), $refused->role . $refused->id);
        }
        self::assertSame(404, $find($user(1, User::ADMIN), 99));
        self::assertSame(404, $find($user(3, User::STUDENT), 99));
    }

    public function testCompleteOnlyFromActive(): void
    {
        $status = fn (): string => self::column('SELECT status FROM internship_assignments')[0];
        $complete = function (int $id): int {
            try {
                (new AssignmentService())->complete($id);
                return 200;
            } catch (HttpException $e) {
                return $e->status;
            }
        };

        // It joins the publishing transaction, so a later failure undoes it.
        try {
            Database::getInstance()->transaction(function (): void {
                (new AssignmentService())->complete(1);
                throw new RuntimeException('Publishing failed');
            });
        } catch (RuntimeException) {
        }
        self::assertSame('ACTIVE', $status());

        self::assertSame(200, $complete(1));
        self::assertSame('COMPLETED', $status());
        foreach (['COMPLETED', 'INCOMPLETE', 'CANCELLED'] as $from) {
            self::$db->query("UPDATE internship_assignments SET status = '$from', status_note = 'x'");
            self::assertSame(409, $complete(1), $from);
            self::assertSame($from, $status());
        }
        self::assertSame(404, $complete(99));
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
