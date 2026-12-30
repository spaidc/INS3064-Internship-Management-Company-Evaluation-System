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
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * FR-01, FR-02 and FR-30 on the configured database, which needs schema.sql.
 * Everything runs in a transaction that is rolled back, so no data is changed.
 */
final class AuthTest extends TestCase
{
    private const PASSWORD = ' Mật khẩu 1 ';
    private const NEW_PASSWORD = 'Another-pass-2';

    private PDO $pdo;

    private Router $router;

    protected function setUp(): void
    {
        $_SESSION = [];
        Clock::fix('2027-01-05 08:00:00');
        $this->pdo = Database::getInstance()->pdo();
        $this->pdo->beginTransaction();

        $this->router = new Router();
        foreach (['web', 'api'] as $file) {
            (require dirname(__DIR__) . "/routes/$file.php")($this->router);
        }
        $action = [FakeController::class, 'echoAction'];
        $this->router->get('/api/test/public', $action, Router::PUBLIC);
        $this->router->get('/api/test/any', $action, Router::LOGGED_IN);
        $this->router->get('/test/any', $action, Router::LOGGED_IN);
        foreach ([User::ADMIN, User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR] as $role) {
            $this->router->get("/api/test/$role", $action, [$role]);
        }
        $this->router->post('/api/test/ADMIN', $action, [User::ADMIN]);
    }

    protected function tearDown(): void
    {
        $this->pdo->rollBack();
        Clock::fix(null);
        $_SESSION = [];
        Auth::reset();
    }

    /** Test 13 and G1: every role opens its own addresses, and gets 403 for the others. */
    #[DataProvider('roles')]
    public function testEachRoleOpensOnlyItsOwnAddresses(string $role): void
    {
        $this->addUser($role);
        $response = $this->login();
        self::assertSame(200, $response->status, $response->body);
        self::assertSame(
            ['full_name' => 'Test', 'role' => $role, 'must_change_password' => false],
            $response->payload['data']
        );
        foreach (self::roles() as [$other]) {
            self::assertSame($other === $role ? 200 : 403, $this->send('GET', "/api/test/$other")->status);
        }
        self::assertSame(200, $this->send('GET', '/api/test/any')->status);
    }

    /** @return list<array{string}> */
    public static function roles(): array
    {
        return [[User::ADMIN], [User::STUDENT], [User::LECTURER], [User::COMPANY_SUPERVISOR]];
    }

    public function testNobodyLoggedIn(): void
    {
        self::assertSame(200, $this->send('GET', '/api/test/public')->status);
        self::assertSame(401, $this->send('GET', '/api/test/any')->status);
        self::assertSame(401, $this->send('GET', '/api/test/ADMIN')->status);
        self::assertSame(401, $this->send('POST', '/api/auth/change-password')->status);

        $page = $this->send('GET', '/test/any');
        self::assertSame(302, $page->status);
        self::assertStringEndsWith('/login', $page->headers['Location']);
    }

    public function testWrongLoginsGetTheSameAnswer(): void
    {
        $this->addUser(User::ADMIN);
        $wrong = $this->login(password: trim(self::PASSWORD));
        $unknown = $this->login('nobody@example.test');
        self::assertSame(422, $wrong->status);
        self::assertSame($wrong->body, $unknown->body);
        self::assertSame(['email', 'password'], array_keys((array) $this->login('', '')->payload['errors']));
        self::assertSame(422, $this->send('POST', '/api/auth/login', ['email' => ['x'], 'password' => ['x']])->status);
        self::assertSame(401, $this->send('GET', '/api/test/any')->status);
    }

    public function testLoginNeedsTheCsrfTokenAndReplacesIt(): void
    {
        $id = $this->addUser(User::ADMIN);
        self::assertSame(403, $this->send('POST', '/api/auth/login', $this->credentials(), 'wrong')->status);

        $old = Csrf::token();
        self::assertSame(200, $this->login()->status);
        self::assertSame(403, $this->send('POST', '/api/test/ADMIN', [], $old)->status);
        self::assertSame(200, $this->send('POST', '/api/test/ADMIN')->status);
        self::assertSame('2027-01-05 08:00:00', $this->column($id, 'last_login_at'));
    }

    public function testLogout(): void
    {
        $this->addUser(User::ADMIN);
        $this->login();
        self::assertSame(200, $this->send('POST', '/api/auth/logout')->status);
        self::assertSame(401, $this->send('GET', '/api/test/any')->status);
        self::assertSame(401, $this->send('POST', '/api/auth/logout')->status);
    }

    public function testLockedAccountIsRefusedOnTheNextRequest(): void
    {
        $id = $this->addUser(User::STUDENT);
        $this->login();
        self::assertSame(200, $this->send('GET', '/api/test/any')->status);

        $this->pdo->exec("UPDATE users SET account_status = 'LOCKED' WHERE user_id = $id");
        self::assertSame(401, $this->send('GET', '/api/test/any')->status);
        self::assertSame(422, $this->login(password: 'wrong')->status, 'The lock is told only to the owner');
        $refused = $this->login();
        self::assertSame(403, $refused->status);
        self::assertStringContainsString('khóa', $refused->payload['message']);
    }

    public function testARoleChangeCountsOnTheNextRequest(): void
    {
        $id = $this->addUser(User::ADMIN);
        $this->login();
        $this->pdo->exec("UPDATE users SET role = 'LECTURER' WHERE user_id = $id");
        self::assertSame(403, $this->send('GET', '/api/test/ADMIN')->status);
    }

    public function testNewAccountCanOnlyChangeItsPassword(): void
    {
        $this->addUser(User::STUDENT, mustChange: true);
        self::assertTrue($this->login()->payload['data']['must_change_password']);

        foreach (['/api/test/any', '/api/test/STUDENT'] as $path) {
            $refused = $this->send('GET', $path);
            self::assertSame(403, $refused->status);
            self::assertSame('REQUIRED', $refused->payload['errors']->must_change_password);
        }
        self::assertStringEndsWith('/change-password', $this->send('GET', '/test/any')->headers['Location']);

        self::assertSame(200, $this->changePassword()->status);
        self::assertSame(200, $this->send('GET', '/api/test/STUDENT')->status);
        $this->send('POST', '/api/auth/logout');
        self::assertSame(422, $this->login()->status, 'The old password is worthless');
        self::assertFalse($this->login(password: self::NEW_PASSWORD)->payload['data']['must_change_password']);
    }

    public function testNewAccountCanLogOut(): void
    {
        $this->addUser(User::STUDENT, mustChange: true);
        $this->login();
        self::assertSame(200, $this->send('POST', '/api/auth/logout')->status);
    }

    public function testOtherSessionsEndAfterAPasswordChange(): void
    {
        $this->addUser(User::STUDENT);
        $this->login();
        $otherDevice = $_SESSION;
        self::assertSame(200, $this->changePassword()->status);

        $_SESSION = $otherDevice;
        self::assertSame(401, $this->send('GET', '/api/test/any')->status);
    }

    /** @param array<string, string> $input */
    #[DataProvider('wrongPasswordChanges')]
    public function testWrongPasswordChangeIsRefused(array $input, string $field): void
    {
        $id = $this->addUser(User::STUDENT);
        $this->login();
        $before = $this->column($id, 'password_hash');
        $response = $this->changePassword($input);
        self::assertSame(422, $response->status);
        self::assertSame([$field], array_keys((array) $response->payload['errors']));
        self::assertSame($before, $this->column($id, 'password_hash'));
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function wrongPasswordChanges(): array
    {
        $both = static fn (string $new): array => ['new_password' => $new, 'new_password_confirmation' => $new];

        return [
            'wrong current password' => [['current_password' => 'wrong'], 'current_password'],
            'too short' => [$both('1234567'), 'new_password'],
            'over 72 bytes' => [$both(str_repeat('ậ', 25)), 'new_password'],
            'same as before' => [$both(self::PASSWORD), 'new_password'],
            'not repeated' => [['new_password_confirmation' => 'something else'], 'new_password_confirmation'],
            'empty' => [['new_password' => ''], 'new_password'],
        ];
    }

    public function testSessionEndsAfterTwoHoursWithoutARequest(): void
    {
        $this->addUser(User::STUDENT);
        $this->login();
        foreach (['09:59:00' => 200, '11:58:00' => 200, '13:59:00' => 401] as $time => $status) {
            Clock::fix("2027-01-05 $time");
            self::assertSame($status, $this->send('GET', '/api/test/any')->status, $time);
        }
    }

    public function testPagesFollowTheLogin(): void
    {
        $this->addUser(User::STUDENT, mustChange: true, name: '<b>An</b>');
        self::assertStringContainsString(Csrf::token(), $this->send('GET', '/login')->body);
        foreach (['/', '/change-password'] as $path) {
            self::assertStringEndsWith('/login', $this->send('GET', $path)->headers['Location']);
        }

        $this->login();
        self::assertStringEndsWith('/', $this->send('GET', '/login')->headers['Location']);
        self::assertStringEndsWith('/change-password', $this->send('GET', '/')->headers['Location']);
        self::assertStringContainsString('mật khẩu tạm', $this->send('GET', '/change-password')->body);

        $this->changePassword();
        $home = $this->send('GET', '/')->body;
        self::assertStringContainsString('Xin chào, &lt;b&gt;An&lt;/b&gt;', $home);
        self::assertStringContainsString('Sinh viên', $home);
        self::assertStringNotContainsString('mật khẩu tạm', $this->send('GET', '/change-password')->body);
    }

    private function addUser(string $role, bool $mustChange = false, string $name = 'Test'): int
    {
        $companyId = null;
        if ($role === User::COMPANY_SUPERVISOR) {
            $this->pdo->exec("INSERT INTO companies (company_name, created_at) VALUES ('Test', '2027-01-05 08:00:00')");
            $companyId = (int) $this->pdo->lastInsertId();
        }
        $this->pdo->prepare(
            'INSERT INTO users (role, company_id, full_name, email, password_hash, must_change_password, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $role, $companyId, $name, 'auth-test@example.test',
            // The lowest cost keeps the tests fast.
            password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]), (int) $mustChange, '2027-01-05 08:00:00',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    private function column(int $id, string $column): ?string
    {
        return $this->pdo->query("SELECT $column FROM users WHERE user_id = $id")->fetchColumn();
    }

    /** @return array<string, string> */
    private function credentials(): array
    {
        return ['email' => 'auth-test@example.test', 'password' => self::PASSWORD];
    }

    private function login(?string $email = null, ?string $password = null): Response
    {
        $input = $this->credentials();

        return $this->send('POST', '/api/auth/login', [
            'email' => $email ?? $input['email'], 'password' => $password ?? $input['password'],
        ]);
    }

    /** @param array<string, string> $input */
    private function changePassword(array $input = []): Response
    {
        return $this->send('POST', '/api/auth/change-password', $input + [
            'current_password' => self::PASSWORD,
            'new_password' => self::NEW_PASSWORD,
            'new_password_confirmation' => self::NEW_PASSWORD,
        ]);
    }

    /** @param array<string, mixed> $input */
    private function send(string $method, string $path, array $input = [], ?string $token = null): Response
    {
        return (new App($this->router))->handle(
            new Request($method, $path, form: $input, headers: ['x-csrf-token' => $token ?? Csrf::token()])
        );
    }
}
