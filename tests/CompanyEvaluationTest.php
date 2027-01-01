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

/** Company evaluations API & web route on the real schema (FR-21, FR-23, BR-08, BR-09, BR-12). */
final class CompanyEvaluationTest extends SchemaTestCase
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
        Clock::fix('2027-04-20 10:00:00');
        self::actAs(User::COMPANY_SUPERVISOR, 5, 1);
        self::$db->query('SET foreign_key_checks = 0');
        foreach (self::column('SHOW TABLES') as $table) {
            self::$db->query("DELETE FROM $table");
        }
        self::$db->query('SET foreign_key_checks = 1');
        // Assignment 1: student 2, lecturer 4, supervisor 5 (company 1).
        self::insertBaseRows();
        $this->router = new Router();
        (require dirname(__DIR__) . '/routes/api.php')($this->router);
    }

    protected function tearDown(): void
    {
        Clock::fix(null);
        Auth::actAs(null);
    }

    public function testDraftCreateUpdateSubmitAndDelete(): void
    {
        // Draft with empty score is allowed
        $draft = $this->send('POST', '/api/company-evaluations', [
            'assignment_id' => 1,
            'score' => '',
            'comment' => 'Đang tổng hợp kết quả',
        ]);
        self::assertSame(201, $draft->status, $draft->body);
        $eval = $draft->payload['data'];
        $id = $eval['evaluation_id'];
        self::assertNull($eval['score']);
        self::assertSame('DRAFT', $eval['evaluation_status']);

        // Submitting draft while score is empty -> 422 (FR-23)
        $emptySubmit = $this->send('POST', "/api/company-evaluations/$id/submit", []);
        self::assertSame(422, $emptySubmit->status);
        self::assertObjectHasProperty('score', $emptySubmit->payload['errors']);

        // Update draft with valid score
        $updated = $this->send('PUT', "/api/company-evaluations/$id", [
            'score' => '82',
            'comment' => '',
        ]);
        self::assertSame(200, $updated->status, $updated->body);
        self::assertSame('82.00', $updated->payload['data']['score']);

        // Delete draft works and returns 404 afterwards
        self::assertSame(200, $this->send('DELETE', "/api/company-evaluations/$id")->status);
        self::assertSame(404, $this->send('GET', "/api/company-evaluations/$id")->status);

        // Recreate & submit with empty comment (optional per FR-23)
        $recreated = $this->send('POST', '/api/company-evaluations', [
            'assignment_id' => 1,
            'score' => '85.5',
            'comment' => '',
        ]);
        $newId = $recreated->payload['data']['evaluation_id'];
        $submitted = $this->send('POST', "/api/company-evaluations/$newId/submit", []);
        self::assertSame(200, $submitted->status, $submitted->body);
        self::assertSame('SUBMITTED', $submitted->payload['data']['evaluation_status']);
        self::assertSame('85.50', $submitted->payload['data']['score']);
        self::assertSame('2027-04-20 10:00:00', $submitted->payload['data']['submitted_at']);

        // SUBMITTED evaluation cannot be updated, deleted, or resubmitted
        self::assertSame(409, $this->send('PUT', "/api/company-evaluations/$newId", ['score' => '90'])->status);
        self::assertSame(409, $this->send('DELETE', "/api/company-evaluations/$newId")->status);
        self::assertSame(409, $this->send('POST', "/api/company-evaluations/$newId/submit", ['score' => '90'])->status);
    }

    public function testInvalidScoresAndDuplicatesRefused(): void
    {
        foreach (['-1', '100.01', '101', 'abc', '85.123'] as $badScore) {
            $res = $this->send('POST', '/api/company-evaluations', [
                'assignment_id' => 1,
                'score' => $badScore,
            ]);
            self::assertSame(422, $res->status, "score=$badScore");
            self::assertObjectHasProperty('score', $res->payload['errors']);
        }

        $first = $this->send('POST', '/api/company-evaluations', ['assignment_id' => 1, 'score' => '80']);
        self::assertSame(201, $first->status);
        $dup = $this->send('POST', '/api/company-evaluations', ['assignment_id' => 1, 'score' => '85']);
        self::assertSame(409, $dup->status);
        self::assertSame('DUPLICATE', $dup->payload['errors']->assignment_id);
    }

    public function testRolesAndOwnership(): void
    {
        // Another company + supervisor
        self::insert('companies', ['company_id' => 2, 'company_name' => 'C2', 'created_at' => '2027-01-05 08:00:00']);
        self::insert('users', [
            'user_id' => 6,
            'role' => User::COMPANY_SUPERVISOR,
            'company_id' => 2,
            'full_name' => 'Other Sup',
            'email' => 'sup2@example.test',
            'password_hash' => 'x',
            'created_at' => '2027-01-05 08:00:00',
        ]);

        // Owner creates draft
        $evalId = $this->send('POST', '/api/company-evaluations', ['assignment_id' => 1, 'score' => '75'])->payload['data']['evaluation_id'];

        // Other supervisor gets 403 on detail/write and sees 0 rows in list
        self::actAs(User::COMPANY_SUPERVISOR, 6, 2);
        self::assertSame(0, $this->send('GET', '/api/company-evaluations')->payload['data']['total']);
        self::assertSame(403, $this->send('GET', "/api/company-evaluations/$evalId")->status);
        self::assertSame(403, $this->send('PUT', "/api/company-evaluations/$evalId", ['score' => '99'])->status);

        // Admin reads all, cannot write company score directly
        self::actAs(User::ADMIN, 1);
        self::assertSame(200, $this->send('GET', '/api/company-evaluations')->status);
        self::assertSame(200, $this->send('GET', "/api/company-evaluations/$evalId")->status);
        self::assertSame(403, $this->send('PUT', "/api/company-evaluations/$evalId", ['score' => '99'])->status);

        // Student and Lecturer get 403
        foreach ([[User::STUDENT, 2], [User::LECTURER, 4]] as [$role, $uid]) {
            self::actAs($role, $uid);
            self::assertSame(403, $this->send('GET', '/api/company-evaluations')->status, $role);
        }

        // Unauthenticated gets 401
        Auth::actAs(null);
        self::assertSame(401, $this->send('GET', '/api/company-evaluations')->status);
    }

    public function testWebRouteRoles(): void
    {
        $webRouter = new Router();
        (require dirname(__DIR__) . '/routes/web.php')($webRouter);

        self::actAs(User::COMPANY_SUPERVISOR, 5, 1);
        $supPage = (new App($webRouter))->handle(new Request('GET', '/company-evaluations'));
        self::assertSame(200, $supPage->status);
        self::assertStringContainsString('company-evaluations.js', $supPage->body);

        self::actAs(User::ADMIN, 1);
        self::assertSame(200, (new App($webRouter))->handle(new Request('GET', '/company-evaluations'))->status);

        self::actAs(User::STUDENT, 2);
        self::assertSame(403, (new App($webRouter))->handle(new Request('GET', '/company-evaluations'))->status);

        Auth::actAs(null);
        self::assertSame(302, (new App($webRouter))->handle(new Request('GET', '/company-evaluations'))->status);
    }

    private static function actAs(string $role, int $id = 1, ?int $companyId = null): void
    {
        Auth::actAs(new User($id, $role, 'U', 'u@example.test', $companyId));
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
