<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Models\User;
use App\Repositories\UserRepository;

/** The accounts API on the real schema (FR-27, BR-20, test 21 of spec 12.2). */
final class UserTest extends SchemaTestCase
{
    private const INPUT = [
        'role' => User::LECTURER, 'company_id' => '', 'full_name' => 'Trần An', 'email' => 'an@example.test',
        'phone' => '0900', 'account_status' => 'ACTIVE',
    ];

    private static string $configured;

    private Router $router;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // Admin 1, students 2 and 3, lecturer 4 and supervisor 5 (both with assignment 1).
        self::insertBaseRows();
        self::insert('companies', ['company_id' => 2, 'company_name' => 'C2', 'created_at' => '2027-01-05 08:00:00']);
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
        self::$db->query('DELETE FROM users WHERE user_id > 5');
        // Nobody uses supervisor 6.
        self::insert('users', ['user_id' => 6] + self::user('u6@example.test', User::COMPANY_SUPERVISOR));
        self::actAs(User::ADMIN);
        $this->router = new Router();
        foreach (['web', 'api'] as $file) {
            (require dirname(__DIR__) . "/routes/$file.php")($this->router);
        }
    }

    protected function tearDown(): void
    {
        Auth::actAs(null);
    }

    public function testCreateReadUpdateDelete(): void
    {
        $created = $this->send('POST', '/api/users', self::INPUT);
        self::assertSame(201, $created->status, $created->body);
        $user = $created->payload['data'];
        $id = $user['user_id'];
        self::assertSame(['LECTURER', null, 'ACTIVE', true], [
            $user['role'], $user['company_id'], $user['account_status'], $user['must_change_password'],
        ]);

        $change = ['full_name' => 'Trần Bình', 'phone' => '', 'account_status' => 'LOCKED'] + self::INPUT;
        self::assertSame(200, $this->send('PUT', "/api/users/$id", $change)->status);
        $read = $this->send('GET', "/api/users/$id")->payload['data'];
        self::assertSame(['Trần Bình', null, 'LOCKED'], [$read['full_name'], $read['phone'], $read['account_status']]);
        self::assertSame(200, $this->send('PUT', "/api/users/$id", $change)->status, 'saved again, no change');

        self::assertSame(200, $this->send('DELETE', "/api/users/$id")->status);
        foreach ([['GET', ''], ['PUT', ''], ['DELETE', ''], ['POST', '/reset-password']] as [$method, $action]) {
            self::assertSame(404, $this->send($method, "/api/users/$id$action", self::INPUT)->status, $method);
        }
    }

    /** Gap 1: shown once, saved only as a hash, and it must be changed. */
    public function testTemporaryPasswords(): void
    {
        $user = $this->send('POST', '/api/users', self::INPUT)->payload['data'];
        $first = $user['temporary_password'];
        $this->assertPassword($user['user_id'], $first);

        self::$db->query('UPDATE users SET must_change_password = 0 WHERE user_id = ' . $user['user_id']);
        $reset = $this->send('POST', "/api/users/{$user['user_id']}/reset-password");
        self::assertSame(200, $reset->status, $reset->body);
        $second = $reset->payload['data']['temporary_password'];
        self::assertNotSame($first, $second);
        $this->assertPassword($user['user_id'], $second);

        foreach (['/api/users', "/api/users/{$user['user_id']}"] as $path) {
            $body = $this->send('GET', $path)->body;
            self::assertStringNotContainsString('password_hash', $body);
            self::assertStringNotContainsString('temporary_password', $body);
        }
    }

    public function testWrongInputIsRefused(): void
    {
        foreach ([
            'role' => ['', 'admin', 'GUEST', null, ['ADMIN']],
            'full_name' => ['', ' ', str_repeat('a', 151)],
            'email' => ['', 'abc', str_repeat('a', 250) . '@b.test'],
            'phone' => [str_repeat('1', 31)],
            'account_status' => ['', 'locked'],
            'company_id' => ['x', 1],
        ] as $field => $values) {
            foreach ($values as $value) {
                foreach ([['POST', '/api/users'], ['PUT', '/api/users/6']] as [$method, $path]) {
                    $this->assertRefused(422, $field, $method, $path, [$field => $value] + self::INPUT);
                }
            }
        }
        $this->assertNothingChanged();
    }

    /** BR-20: a supervisor needs a company that exists. */
    public function testASupervisorHasACompany(): void
    {
        $input = ['role' => User::COMPANY_SUPERVISOR] + self::INPUT;
        foreach ([['POST', '/api/users'], ['PUT', '/api/users/6']] as [$method, $path]) {
            $this->assertRefused(422, 'company_id', $method, $path, $input);
            $this->assertRefused(422, 'company_id', $method, $path, ['company_id' => 99] + $input);
        }
        $this->assertNothingChanged();
        $created = $this->send('POST', '/api/users', ['company_id' => '2'] + $input);
        self::assertSame('C2', $created->payload['data']['company_name'], $created->body);
    }

    /** BR-20: a student is created with a profile (M1-07), never here. */
    public function testAStudentIsNotCreatedHere(): void
    {
        $student = ['role' => User::STUDENT] + self::INPUT;
        $this->assertRefused(422, 'role', 'POST', '/api/users', $student);
        $this->assertRefused(422, 'role', 'PUT', '/api/users/6', $student);
        $this->assertNothingChanged();
    }

    public function testTheEmailIsUnique(): void
    {
        foreach ([['POST', '/api/users'], ['PUT', '/api/users/6']] as [$method, $path]) {
            $this->assertRefused(409, 'email', $method, $path, ['email' => 'U4@example.test'] + self::INPUT);
        }
        $this->assertNothingChanged();
    }

    /** BR-20: the role and the company stay once other records use the account; the rest can change. */
    public function testAUsedAccountKeepsItsRoleAndCompany(): void
    {
        $student = ['role' => User::STUDENT, 'email' => 'u2@example.test'] + self::INPUT;
        $supervisor = ['role' => User::COMPANY_SUPERVISOR, 'company_id' => 1, 'email' => 'u5@example.test'] + self::INPUT;
        $this->assertRefused(409, 'role', 'PUT', '/api/users/2', ['role' => User::LECTURER] + $student);
        $this->assertRefused(409, 'role', 'PUT', '/api/users/5', ['role' => User::ADMIN, 'company_id' => ''] + $supervisor);
        $this->assertRefused(409, 'company_id', 'PUT', '/api/users/5', ['company_id' => 2] + $supervisor);
        foreach ([2 => $student, 5 => $supervisor] as $id => $input) {
            self::assertSame(200, $this->send('PUT', "/api/users/$id", $input)->status);
            $this->assertRefused(409, 'user_id', 'DELETE', "/api/users/$id", []);
        }

        // Nobody uses account 6, so both may change.
        $unused = ['email' => 'u6@example.test'] + $supervisor;
        self::assertSame(200, $this->send('PUT', '/api/users/6', ['company_id' => 2] + $unused)->status);
        $lecturer = ['role' => User::LECTURER, 'company_id' => ''] + $unused;
        $changed = $this->send('PUT', '/api/users/6', $lecturer)->payload['data'];
        self::assertSame([User::LECTURER, null], [$changed['role'], $changed['company_id']]);
    }

    /** At least one Admin can always log in. */
    public function testAdminCannotLockOut(): void
    {
        $own = ['role' => User::ADMIN, 'email' => 'u1@example.test'] + self::INPUT;
        $this->assertRefused(409, 'role', 'PUT', '/api/users/1', ['role' => User::LECTURER] + $own);
        $this->assertRefused(409, 'account_status', 'PUT', '/api/users/1', ['account_status' => 'LOCKED'] + $own);
        $this->assertRefused(409, 'user_id', 'DELETE', '/api/users/1', []);
        $this->assertRefused(409, 'user_id', 'POST', '/api/users/1/reset-password', []);
        self::assertSame(200, $this->send('PUT', '/api/users/1', $own)->status);
    }

    /** A foreign key that is missing in the list would become an error 500 on delete. */
    public function testEveryForeignKeyIsChecked(): void
    {
        $listed = [];
        foreach (UserRepository::REFERENCES as $table => $columns) {
            foreach ($columns as $column) {
                $listed[] = "$table.$column";
            }
        }
        sort($listed);
        self::assertSame($listed, self::column(
            "SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'users' ORDER BY 1"
        ));

        self::insert('notifications', [
            'user_id' => 6, 'notification_type' => 'REMINDER', 'title' => 'T', 'message' => 'M', 'created_at' => '2027-01-05 08:00:00',
        ]);
        $this->assertRefused(409, 'user_id', 'DELETE', '/api/users/6', []);
        self::$db->query('DELETE FROM notifications WHERE user_id = 6');
        self::assertSame(200, $this->send('DELETE', '/api/users/6')->status);
    }

    public function testFiltersAndPaging(): void
    {
        self::$db->query("UPDATE users SET full_name = CONCAT('N', user_id), account_status = 'ACTIVE'");
        self::$db->query("UPDATE users SET account_status = 'LOCKED', phone = '0999' WHERE user_id = 4");
        foreach ([
            [[], [1, 2, 3, 4, 5, 6], 6],
            [['q' => 'n3'], [3], 1],
            [['q' => 'u5@'], [5], 1],
            [['q' => '0999'], [4], 1],
            [['q' => '%'], [], 0],
            [['role' => 'STUDENT'], [2, 3], 2],
            [['role' => 'LECTURER', 'status' => 'ACTIVE'], [], 0],
            [['status' => 'LOCKED'], [4], 1],
            [['company_id' => '1'], [5, 6], 2],
            [['page' => '2', 'per_page' => '4'], [5, 6], 6],
        ] as [$query, $ids, $total]) {
            $data = $this->send('GET', '/api/users', query: $query)->payload['data'];
            self::assertSame($ids, array_column($data['items'], 'user_id'), json_encode($query));
            self::assertSame($total, $data['total'], json_encode($query));
        }
        foreach ([['role' => 'x'], ['status' => 'x'], ['company_id' => 'x'], ['per_page' => '101']] as $query) {
            self::assertSame(422, $this->send('GET', '/api/users', query: $query)->status);
        }
    }

    public function testOnlyAdmin(): void
    {
        self::assertStringContainsString('/modules/users.js', $this->send('GET', '/users')->body);
        foreach ([User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR, null] as $role) {
            $role === null ? Auth::actAs(null) : self::actAs($role);
            foreach ([
                ['GET', '/api/users'], ['GET', '/api/users/1'], ['POST', '/api/users'], ['PUT', '/api/users/6'],
                ['DELETE', '/api/users/6'], ['POST', '/api/users/6/reset-password'],
            ] as [$method, $path]) {
                $status = $this->send($method, $path, self::INPUT)->status;
                self::assertSame($role === null ? 401 : 403, $status, "$role $method $path");
            }
            self::assertSame($role === null ? 302 : 403, $this->send('GET', '/users')->status, (string) $role);
        }
        $this->assertNothingChanged();
    }

    private function assertPassword(int $id, string $password): void
    {
        [$hash, $mustChange] = self::$db
            ->query("SELECT password_hash, must_change_password FROM users WHERE user_id = $id")->fetch_row();
        self::assertSame(12, strlen($password));
        self::assertTrue(password_verify($password, $hash));
        self::assertSame('1', (string) $mustChange);
    }

    /** @param array<string, mixed> $input */
    private function assertRefused(int $status, string $field, string $method, string $path, array $input): void
    {
        $response = $this->send($method, $path, $input);
        $case = "$method $path " . json_encode($input);
        self::assertSame($status, $response->status, $case);
        self::assertSame([$field], array_keys((array) $response->payload['errors']), $case);
    }

    private function assertNothingChanged(): void
    {
        self::assertSame(['6'], self::column('SELECT COUNT(*) FROM users'));
        self::assertSame(
            ['COMPANY_SUPERVISOR 1 u6@example.test x'],
            self::column("SELECT CONCAT_WS(' ', role, company_id, email, password_hash) FROM users WHERE user_id = 6")
        );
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
