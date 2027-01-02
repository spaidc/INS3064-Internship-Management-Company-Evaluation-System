<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Router;
use App\Models\User;

/** Role-aware dashboard frame route tests (M4-09). */
final class DashboardTest extends SchemaTestCase
{
    private Router $router;

    protected function setUp(): void
    {
        Auth::actAs(null);
        $this->router = new Router();
        (require dirname(__DIR__) . '/routes/web.php')($this->router);
    }

    protected function tearDown(): void
    {
        Auth::actAs(null);
    }

    public function testGuestRedirectsToLogin(): void
    {
        $res = (new App($this->router))->handle(new Request('GET', '/'));
        self::assertSame(302, $res->status);
        self::assertStringEndsWith('/login', $res->headers['Location']);
    }

    public function testEachRoleSeesDistinctHeroEscapedGreetingAndOwnLinks(): void
    {
        $cases = [
            [
                'role' => User::ADMIN,
                'company_id' => null,
                'hero' => 'hero-role-admin.svg',
                'must_have' => ['/semesters', '/evaluations', '/final-grades', '/compliance/at-risk'],
                'must_not_have' => ['/lecturer-evaluations', '/company-evaluations', '/my-result'],
            ],
            [
                'role' => User::STUDENT,
                'company_id' => null,
                'hero' => 'hero-campus.jpg',
                'must_have' => ['/positions', '/applications', '/proposals', '/journals', '/my-result'],
                'must_not_have' => ['/semesters', '/evaluations', '/lecturer-evaluations', '/company-evaluations'],
            ],
            [
                'role' => User::LECTURER,
                'company_id' => null,
                'hero' => 'hero-role-lecturer.svg',
                'must_have' => ['/assignments', '/journals', '/lecturer-evaluations', '/compliance/at-risk'],
                'must_not_have' => ['/semesters', '/evaluations', '/company-evaluations', '/my-result'],
            ],
            [
                'role' => User::COMPANY_SUPERVISOR,
                'company_id' => 1,
                'hero' => 'hero-role-company.svg',
                'must_have' => ['/assignments', '/company-evaluations', '/notifications'],
                'must_not_have' => ['/semesters', '/evaluations', '/lecturer-evaluations', '/my-result', '/journals'],
            ],
        ];

        foreach ($cases as $case) {
            Auth::actAs(new User(10, $case['role'], '<b>An</b>', 'an@example.test', $case['company_id']));
            $res = (new App($this->router))->handle(new Request('GET', '/'));
            self::assertSame(200, $res->status, $case['role']);
            self::assertStringContainsString('Xin chào, &lt;b&gt;An&lt;/b&gt;', $res->body, $case['role']);
            self::assertStringContainsString('dashboard.js', $res->body, $case['role']);
            self::assertStringContainsString($case['hero'], $res->body, $case['role']);

            foreach ($case['must_have'] as $path) {
                self::assertStringContainsString('href="' . $path . '"', $res->body, $case['role'] . " missing $path");
            }
            foreach ($case['must_not_have'] as $path) {
                self::assertStringNotContainsString('href="' . $path . '"', $res->body, $case['role'] . " leaked $path");
            }
        }
    }
}
