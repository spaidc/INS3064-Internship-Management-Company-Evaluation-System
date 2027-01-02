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
use App\Services\EvaluationService;

/** Lecturer evaluations API & web route on the real schema (FR-22, FR-23, BR-08, BR-09, BR-12). */
final class LecturerEvaluationTest extends SchemaTestCase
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
        Clock::fix('2027-04-22 14:30:00');
        self::actAs(User::LECTURER, 4);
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
        $draft = $this->send('POST', '/api/lecturer-evaluations', [
            'assignment_id' => 1,
            'score' => '',
            'comment' => 'Chờ báo cáo cuối kỳ',
        ]);
        self::assertSame(201, $draft->status, $draft->body);
        $id = $draft->payload['data']['evaluation_id'];
        self::assertNull($draft->payload['data']['score']);
        self::assertSame('DRAFT', $draft->payload['data']['evaluation_status']);

        self::assertSame(422, $this->send('POST', "/api/lecturer-evaluations/$id/submit", [])->status);

        $updated = $this->send('PUT', "/api/lecturer-evaluations/$id", [
            'score' => '90',
            'comment' => '',
        ]);
        self::assertSame(200, $updated->status, $updated->body);
        self::assertSame('90.00', $updated->payload['data']['score']);

        self::assertSame(200, $this->send('DELETE', "/api/lecturer-evaluations/$id")->status);
        self::assertSame(404, $this->send('GET', "/api/lecturer-evaluations/$id")->status);

        $recreated = $this->send('POST', '/api/lecturer-evaluations', [
            'assignment_id' => 1,
            'score' => '90',
            'comment' => '',
        ]);
        $newId = $recreated->payload['data']['evaluation_id'];
        $submitted = $this->send('POST', "/api/lecturer-evaluations/$newId/submit", []);
        self::assertSame(200, $submitted->status, $submitted->body);
        self::assertSame('SUBMITTED', $submitted->payload['data']['evaluation_status']);
        self::assertSame('90.00', $submitted->payload['data']['score']);
        self::assertSame('2027-04-22 14:30:00', $submitted->payload['data']['submitted_at']);

        self::assertSame(409, $this->send('PUT', "/api/lecturer-evaluations/$newId", ['score' => '80'])->status);
        self::assertSame(409, $this->send('DELETE', "/api/lecturer-evaluations/$newId")->status);
        self::assertSame(409, $this->send('POST', "/api/lecturer-evaluations/$newId/submit", ['score' => '80'])->status);
    }

    public function testInvalidScoresAndDuplicatesRefused(): void
    {
        foreach (['-1', '100.01', '101', 'abc', '90.123'] as $badScore) {
            $res = $this->send('POST', '/api/lecturer-evaluations', [
                'assignment_id' => 1,
                'score' => $badScore,
            ]);
            self::assertSame(422, $res->status, "score=$badScore");
            self::assertObjectHasProperty('score', $res->payload['errors']);
        }

        self::assertSame(201, $this->send('POST', '/api/lecturer-evaluations', ['assignment_id' => 1, 'score' => '85'])->status);
        $dup = $this->send('POST', '/api/lecturer-evaluations', ['assignment_id' => 1, 'score' => '88']);
        self::assertSame(409, $dup->status);
        self::assertSame('DUPLICATE', $dup->payload['errors']->assignment_id);
    }

    public function testRolesAndOwnership(): void
    {
        // Another lecturer
        self::insert('users', [
            'user_id' => 6,
            'role' => User::LECTURER,
            'company_id' => null,
            'full_name' => 'Other Lecturer',
            'email' => 'lec2@example.test',
            'password_hash' => 'x',
            'created_at' => '2027-01-05 08:00:00',
        ]);

        $evalId = $this->send('POST', '/api/lecturer-evaluations', ['assignment_id' => 1, 'score' => '82'])->payload['data']['evaluation_id'];

        // Other lecturer gets 403 and sees 0 items
        self::actAs(User::LECTURER, 6);
        self::assertSame(0, $this->send('GET', '/api/lecturer-evaluations')->payload['data']['total']);
        self::assertSame(403, $this->send('GET', "/api/lecturer-evaluations/$evalId")->status);
        self::assertSame(403, $this->send('PUT', "/api/lecturer-evaluations/$evalId", ['score' => '99'])->status);

        // Admin reads all, cannot write lecturer score directly
        self::actAs(User::ADMIN, 1);
        self::assertSame(200, $this->send('GET', '/api/lecturer-evaluations')->status);
        self::assertSame(200, $this->send('GET', "/api/lecturer-evaluations/$evalId")->status);
        self::assertSame(403, $this->send('PUT', "/api/lecturer-evaluations/$evalId", ['score' => '99'])->status);

        // Student and Company Supervisor get 403
        self::actAs(User::STUDENT, 2);
        self::assertSame(403, $this->send('GET', '/api/lecturer-evaluations')->status);
        self::actAs(User::COMPANY_SUPERVISOR, 5, 1);
        self::assertSame(403, $this->send('GET', '/api/lecturer-evaluations')->status);

        Auth::actAs(null);
        self::assertSame(401, $this->send('GET', '/api/lecturer-evaluations')->status);
    }

    public function testWebRouteRoles(): void
    {
        $webRouter = new Router();
        (require dirname(__DIR__) . '/routes/web.php')($webRouter);

        self::actAs(User::LECTURER, 4);
        $lecPage = (new App($webRouter))->handle(new Request('GET', '/lecturer-evaluations'));
        self::assertSame(200, $lecPage->status);
        self::assertStringContainsString('lecturer-evaluations.js', $lecPage->body);

        self::actAs(User::ADMIN, 1);
        self::assertSame(200, (new App($webRouter))->handle(new Request('GET', '/lecturer-evaluations'))->status);

        self::actAs(User::STUDENT, 2);
        self::assertSame(403, (new App($webRouter))->handle(new Request('GET', '/lecturer-evaluations'))->status);

        self::actAs(User::COMPANY_SUPERVISOR, 5, 1);
        self::assertSame(403, (new App($webRouter))->handle(new Request('GET', '/lecturer-evaluations'))->status);

        Auth::actAs(null);
        self::assertSame(302, (new App($webRouter))->handle(new Request('GET', '/lecturer-evaluations'))->status);
    }

    public function testAdminReopenSubmittedDeletesUnpublishedFinalGradeAndBlocksPublished(): void
    {
        // Lecturer creates & submits evaluation on assignment 1.
        self::actAs(User::LECTURER, 4);
        $draft = $this->send('POST', '/api/lecturer-evaluations', ['assignment_id' => 1, 'score' => '88']);
        $evalId = $draft->payload['data']['evaluation_id'];

        // Non-Admin cannot reopen; Admin cannot reopen a DRAFT.
        self::assertSame(403, $this->send('POST', "/api/lecturer-evaluations/$evalId/reopen")->status);
        self::actAs(User::ADMIN, 1);
        $notSubmitted = $this->send('POST', "/api/lecturer-evaluations/$evalId/reopen");
        self::assertSame(409, $notSubmitted->status);
        self::assertSame('NOT_SUBMITTED', $notSubmitted->payload['errors']->status);

        // Submit evaluation.
        self::actAs(User::LECTURER, 4);
        self::assertSame(200, $this->send('POST', "/api/lecturer-evaluations/$evalId/submit", [])->status);

        // Insert unpublished final_grades row.
        self::insert('final_grades', [
            'final_grade_id' => 1,
            'assignment_id' => 1,
            'company_score' => 80.00,
            'lecturer_score' => 88.00,
            'company_weight' => 50.00,
            'lecturer_weight' => 50.00,
            'passing_score' => 50.00,
            'journal_rate' => 100.00,
            'min_journal_rate' => 80.00,
            'calculated_score' => 84.00,
            'pass_status' => 'PASSED',
            'calculated_at' => '2027-04-22 14:30:00',
            'published_at' => null,
        ]);

        // Admin reopen deletes unpublished final_grades and reverts to DRAFT.
        self::actAs(User::ADMIN, 1);
        $reopened = $this->send('POST', "/api/lecturer-evaluations/$evalId/reopen");
        self::assertSame(200, $reopened->status, $reopened->body);
        self::assertSame('DRAFT', $reopened->payload['data']['evaluation_status']);
        self::assertNull($reopened->payload['data']['submitted_at']);
        self::assertSame(0, (int) self::$db->query('SELECT COUNT(*) FROM final_grades WHERE assignment_id = 1')->fetchColumn());

        // Lecturer re-submits; now final_grades is published, so Admin reopen must fail with 409 PUBLISHED.
        self::actAs(User::LECTURER, 4);
        self::assertSame(200, $this->send('POST', "/api/lecturer-evaluations/$evalId/submit", ['score' => '91'])->status);
        self::insert('final_grades', [
            'final_grade_id' => 2,
            'assignment_id' => 1,
            'company_score' => 80.00,
            'lecturer_score' => 91.00,
            'company_weight' => 50.00,
            'lecturer_weight' => 50.00,
            'passing_score' => 50.00,
            'journal_rate' => 100.00,
            'min_journal_rate' => 80.00,
            'calculated_score' => 85.50,
            'pass_status' => 'PASSED',
            'calculated_at' => '2027-04-22 14:30:00',
            'published_at' => '2027-04-22 15:00:00',
        ]);

        self::actAs(User::ADMIN, 1);
        $blocked = $this->send('POST', "/api/lecturer-evaluations/$evalId/reopen");
        self::assertSame(409, $blocked->status);
        self::assertSame('PUBLISHED', $blocked->payload['errors']->final_grade);
        self::assertSame(1, (int) self::$db->query('SELECT COUNT(*) FROM final_grades WHERE assignment_id = 1')->fetchColumn());
    }

    public function testEvaluatorChangedRemovesDraftAndPreservesSubmitted(): void
    {
        $service = new EvaluationService();

        // Draft on lecturer side is deleted when evaluator changes.
        self::actAs(User::LECTURER, 4);
        $lecDraft = $this->send('POST', '/api/lecturer-evaluations', ['assignment_id' => 1, 'score' => '75']);
        $lecId = $lecDraft->payload['data']['evaluation_id'];
        $service->evaluatorChanged(1, 'lecturer');
        self::assertSame(404, $this->send('GET', "/api/lecturer-evaluations/$lecId")->status);

        // Submitted on company side is preserved when evaluator changes.
        self::actAs(User::COMPANY_SUPERVISOR, 5, 1);
        $cmpDraft = $this->send('POST', '/api/company-evaluations', ['assignment_id' => 1, 'score' => '86']);
        $cmpId = $cmpDraft->payload['data']['evaluation_id'];
        self::assertSame(200, $this->send('POST', "/api/company-evaluations/$cmpId/submit", [])->status);
        $service->evaluatorChanged(1, 'company');
        $after = $this->send('GET', "/api/company-evaluations/$cmpId");
        self::assertSame(200, $after->status);
        self::assertSame('SUBMITTED', $after->payload['data']['evaluation_status']);
    }

    public function testAdminEvaluationsWebRoute(): void
    {
        $webRouter = new Router();
        (require dirname(__DIR__) . '/routes/web.php')($webRouter);

        self::actAs(User::ADMIN, 1);
        $page = (new App($webRouter))->handle(new Request('GET', '/evaluations'));
        self::assertSame(200, $page->status);
        self::assertStringContainsString('admin-evaluations.js', $page->body);

        foreach ([User::LECTURER, User::COMPANY_SUPERVISOR, User::STUDENT] as $role) {
            self::actAs($role, 4, $role === User::COMPANY_SUPERVISOR ? 1 : null);
            self::assertSame(403, (new App($webRouter))->handle(new Request('GET', '/evaluations'))->status);
        }

        Auth::actAs(null);
        self::assertSame(302, (new App($webRouter))->handle(new Request('GET', '/evaluations'))->status);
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
