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
use App\Services\JournalStats;

/**
 * Tests M3-07 on the real schema:
 * - FR-16 (timeline, draft, update, delete, submit, resubmit)
 * - BR-06 (Test 7: duplicate week refused)
 * - BR-07 (Test 8: locked APPROVED/SUBMITTED/inactive assignment refused)
 * - BR-12 (Test 13: roles & ownership 403 on API and web routes)
 * - BR-23 (Test 25: future week, week > totalWeeks, first submit past finalDate refused; NEEDS_REVISION resubmit allowed)
 * - JournalStats::rate() and JournalStats::hasRevisionInTime() (BR-10, BR-16)
 * - CSRF protection (Test 20)
 */
final class JournalTest extends SchemaTestCase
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
        // Base assignment 1: actual_start_date = 2027-02-01, semester internship_end_date = 2027-05-01
        // 90 inclusive days = 13 weeks (week 13 is short: 2027-04-26..2027-05-01).
        // Week 1: 2027-02-01..2027-02-07 | due: 2027-02-10 | final: 2027-02-17.
        Clock::fix('2027-02-08 09:00:00');
        self::actAs(User::STUDENT, 2);

        self::$db->query('SET foreign_key_checks = 0');
        foreach (self::column('SHOW TABLES') as $table) {
            self::$db->query("DELETE FROM $table");
        }
        self::$db->query('SET foreign_key_checks = 1');

        self::insertBaseRows();

        $this->router = new Router();
        foreach (['web', 'api'] as $file) {
            (require dirname(__DIR__) . "/routes/$file.php")($this->router);
        }
    }

    protected function tearDown(): void
    {
        Clock::fix(null);
        Auth::actAs(null);
    }

    public function testDraftCreateUpdateDeleteAndSubmitFlow(): void
    {
        // Create blank draft for week 1 (started on 2027-02-01, today is 2027-02-08).
        $draft = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => '',
            'hours_worked' => '38.5',
            'learning_outcomes' => 'Hiểu cấu trúc dự án',
            'challenges' => '',
            'next_week_plan' => 'Viết API tuần 2',
        ]);
        self::assertSame(201, $draft->status, $draft->body);
        $id = $draft->payload['data']['journal_id'];
        self::assertSame('DRAFT', $draft->payload['data']['status']);
        self::assertSame('38.50', $draft->payload['data']['hours_worked']);
        self::assertNull($draft->payload['data']['first_submitted_at']);

        // Submitting without tasks_completed returns 422.
        $emptySubmit = $this->send('POST', "/api/journals/$id/submit", []);
        self::assertSame(422, $emptySubmit->status);
        self::assertObjectHasProperty('tasks_completed', $emptySubmit->payload['errors']);

        // Update draft content.
        $updated = $this->send('PUT', "/api/journals/$id", [
            'tasks_completed' => 'Hoàn thành thiết lập môi trường và đọc spec.',
            'hours_worked' => '40',
            'learning_outcomes' => 'Nắm rõ PDO và MVC.',
            'challenges' => 'Cấu hình PHPUnit ban đầu.',
            'next_week_plan' => 'Triển khai Repository.',
        ]);
        self::assertSame(200, $updated->status, $updated->body);
        self::assertSame('40.00', $updated->payload['data']['hours_worked']);

        // Delete draft works, then 404 on refetch.
        self::assertSame(200, $this->send('DELETE', "/api/journals/$id")->status);
        self::assertSame(404, $this->send('GET', "/api/journals/$id")->status);

        // Recreate and submit on time (due 2027-02-10, today 2027-02-08).
        $draft2 = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => 'Hoàn thành công việc tuần 1.',
            'hours_worked' => '40',
        ]);
        self::assertSame(201, $draft2->status);
        $id2 = $draft2->payload['data']['journal_id'];

        $submitted = $this->send('POST', "/api/journals/$id2/submit", []);
        self::assertSame(200, $submitted->status, $submitted->body);
        self::assertSame('SUBMITTED', $submitted->payload['data']['status']);
        self::assertSame('2027-02-08 09:00:00', $submitted->payload['data']['first_submitted_at']);
        self::assertSame('2027-02-08 09:00:00', $submitted->payload['data']['submitted_at']);
        self::assertFalse($submitted->payload['data']['is_late']);
    }

    /** Acceptance Test 7 (BR-06): duplicate week for same assignment is refused with 409. */
    public function testDuplicateWeekIsRefusedWith409(): void
    {
        self::assertSame(201, $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => 'Tuần 1 lần 1',
        ])->status);

        $dup = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => 'Tuần 1 lần 2',
        ]);
        self::assertSame(409, $dup->status, $dup->body);
        self::assertSame('DUPLICATE', $dup->payload['errors']->week_number);
    }

    /** Acceptance Test 8 (BR-07): APPROVED and SUBMITTED journals are locked; inactive assignments refused. */
    public function testLockedJournalsCannotBeEditedSubmittedOrDeleted(): void
    {
        $submittedId = self::insert('weekly_journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => 'Tuần 1',
            'status' => 'SUBMITTED',
            'first_submitted_at' => '2027-02-08 08:00:00',
            'submitted_at' => '2027-02-08 08:00:00',
            'updated_at' => '2027-02-08 08:00:00',
        ]);
        $approvedId = self::insert('weekly_journals', [
            'assignment_id' => 1,
            'week_number' => 2,
            'tasks_completed' => 'Tuần 2',
            'status' => 'APPROVED',
            'first_submitted_at' => '2027-02-08 08:00:00',
            'submitted_at' => '2027-02-08 08:00:00',
            'updated_at' => '2027-02-08 08:00:00',
        ]);

        foreach ([$submittedId, $approvedId] as $id) {
            self::assertSame(409, $this->send('PUT', "/api/journals/$id", ['tasks_completed' => 'Sửa'])->status);
            self::assertSame(409, $this->send('POST', "/api/journals/$id/submit", ['tasks_completed' => 'Gửi'])->status);
            self::assertSame(409, $this->send('DELETE', "/api/journals/$id")->status);
        }

        // Non-ACTIVE assignment cannot receive new journals.
        self::$db->query("UPDATE internship_assignments SET status = 'COMPLETED' WHERE assignment_id = 1");
        Clock::fix('2027-02-20 10:00:00');
        $inactive = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 3,
            'tasks_completed' => 'Không được tạo',
        ]);
        self::assertSame(409, $inactive->status);
        self::assertSame('NOT_ACTIVE', $inactive->payload['errors']->assignment_id);
    }

    /**
     * Acceptance Test 25 (BR-23):
     * - Week not started yet -> refused (409)
     * - Week beyond totalWeeks -> refused (422)
     * - First submission after finalDate -> refused (409)
     * - Resubmission of NEEDS_REVISION after finalDate -> allowed & keeps first_submitted_at!
     */
    public function testTimeRulesAndNeedsRevisionExemption(): void
    {
        // Today = 2027-02-08 -> Week 2 started today, Week 3 starts 2027-02-15 (not started!).
        $future = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 3,
            'tasks_completed' => 'Viết trước tuần 3',
        ]);
        self::assertSame(409, $future->status, $future->body);
        self::assertSame('WEEK_NOT_STARTED', $future->payload['errors']->week_number);

        // Week > totalWeeks (13 weeks total -> 14 is invalid; 0 and -1 also invalid).
        foreach ([0, -1, 14] as $badWeek) {
            $res = $this->send('POST', '/api/journals', [
                'assignment_id' => 1,
                'week_number' => $badWeek,
                'tasks_completed' => 'Tuần sai',
            ]);
            self::assertSame(422, $res->status, "week=$badWeek");
            self::assertObjectHasProperty('week_number', $res->payload['errors']);
        }

        // Create a valid draft for Week 1 while still before final_date (2027-02-17).
        $w1Draft = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => 'Bản nháp tuần 1',
        ]);
        self::assertSame(201, $w1Draft->status);
        $w1Id = $w1Draft->payload['data']['journal_id'];

        // Week 2: submit LATE (due 2027-02-17, final 2027-02-24) on 2027-02-20 -> allowed & is_late = true!
        Clock::fix('2027-02-20 15:30:00');
        $w2 = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 2,
            'tasks_completed' => 'Nộp trễ tuần 2 nhưng còn trong hạn chót.',
        ]);
        self::assertSame(201, $w2->status);
        $w2Id = $w2->payload['data']['journal_id'];
        $w2Sub = $this->send('POST', "/api/journals/$w2Id/submit", []);
        self::assertSame(200, $w2Sub->status, $w2Sub->body);
        self::assertTrue($w2Sub->payload['data']['is_late']);

        // Now it is 2027-02-20, which is AFTER Week 1's final_date (2027-02-17):
        // First submission of Week 1 draft MUST be refused!
        $pastFinalSubmit = $this->send('POST', "/api/journals/$w1Id/submit", []);
        self::assertSame(409, $pastFinalSubmit->status, $pastFinalSubmit->body);
        self::assertSame('PAST_FINAL_DEADLINE', $pastFinalSubmit->payload['errors']->week_number);

        // Editing an expired DRAFT past final_date is also refused.
        self::assertSame(409, $this->send('PUT', "/api/journals/$w1Id", ['tasks_completed' => 'Sửa muộn'])->status);

        // Creating a brand-new draft for an expired week (no journal yet) is refused.
        self::$db->query("DELETE FROM weekly_journals WHERE journal_id = $w1Id");
        $pastFinalCreate = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => 'Tạo mới sau hạn chót',
        ]);
        self::assertSame(409, $pastFinalCreate->status);
        self::assertSame('PAST_FINAL_DEADLINE', $pastFinalCreate->payload['errors']->week_number);

        // Resubmission exemption (BR-23): mark Week 2 NEEDS_REVISION, advance Clock past Week 2 final_date (2027-02-24).
        self::$db->query("UPDATE weekly_journals SET status = 'NEEDS_REVISION' WHERE journal_id = $w2Id");
        self::insert('journal_feedback', [
            'journal_id' => $w2Id,
            'reviewer_id' => 4,
            'feedback_text' => 'Bổ sung chi tiết kiểm thử.',
            'decision' => 'NEEDS_REVISION',
            'created_at' => '2027-02-21 10:00:00',
        ]);

        // Cannot delete a NEEDS_REVISION journal.
        self::assertSame(409, $this->send('DELETE', "/api/journals/$w2Id")->status);

        Clock::fix('2027-03-10 11:00:00'); // Well past Week 2 final_date (2027-02-24).
        $resub = $this->send('POST', "/api/journals/$w2Id/submit", [
            'tasks_completed' => 'Đã bổ sung đầy đủ chi tiết kiểm thử theo góp ý.',
            'hours_worked' => '42',
        ]);
        self::assertSame(200, $resub->status, $resub->body);
        self::assertSame('SUBMITTED', $resub->payload['data']['status']);
        // Original first_submitted_at is preserved; submitted_at updated to new Clock::now().
        self::assertSame('2027-02-20 15:30:00', $resub->payload['data']['first_submitted_at']);
        self::assertSame('2027-03-10 11:00:00', $resub->payload['data']['submitted_at']);
        self::assertTrue($resub->payload['data']['is_late']);
    }

    public function testInvalidHoursWorkedAreRefusedWith422(): void
    {
        foreach (['-1', '168.01', '200', 'abc', '40.123'] as $badHours) {
            $res = $this->send('POST', '/api/journals', [
                'assignment_id' => 1,
                'week_number' => 1,
                'hours_worked' => $badHours,
            ]);
            self::assertSame(422, $res->status, "hours=$badHours");
            self::assertObjectHasProperty('hours_worked', $res->payload['errors']);
        }
    }

    public function testJournalStatsRateAndHasRevisionInTime(): void
    {
        $stats = new JournalStats();

        // Shorten assignment 1 to exact 12 weeks: 2027-02-01..2027-04-25 (84 inclusive days = 12 weeks).
        self::$db->query("UPDATE internship_assignments SET actual_end_date = '2027-04-25' WHERE assignment_id = 1");

        self::assertSame(0.0, $stats->rate(1));
        self::assertSame(0.0, $stats->rate(99999));
        self::assertFalse($stats->hasRevisionInTime(1));
        self::assertFalse($stats->hasRevisionInTime(99999));

        // 8 weeks counted (6 APPROVED + 2 SUBMITTED), 1 DRAFT (not counted), 1 NEEDS_REVISION (not counted) -> 8/12 = 66.67%.
        for ($w = 1; $w <= 6; $w++) {
            self::insert('weekly_journals', [
                'assignment_id' => 1, 'week_number' => $w, 'tasks_completed' => "W$w",
                'status' => 'APPROVED', 'first_submitted_at' => '2027-02-10 08:00:00',
                'submitted_at' => '2027-02-10 08:00:00', 'updated_at' => '2027-02-10 08:00:00',
            ]);
        }
        for ($w = 7; $w <= 8; $w++) {
            self::insert('weekly_journals', [
                'assignment_id' => 1, 'week_number' => $w, 'tasks_completed' => "W$w",
                'status' => 'SUBMITTED', 'first_submitted_at' => '2027-03-20 08:00:00',
                'submitted_at' => '2027-03-20 08:00:00', 'updated_at' => '2027-03-20 08:00:00',
            ]);
        }
        self::insert('weekly_journals', [
            'assignment_id' => 1, 'week_number' => 9, 'tasks_completed' => 'Draft',
            'status' => 'DRAFT', 'updated_at' => '2027-03-25 08:00:00',
        ]);
        $revJournalId = self::insert('weekly_journals', [
            'assignment_id' => 1, 'week_number' => 10, 'tasks_completed' => 'Rev',
            'status' => 'NEEDS_REVISION', 'first_submitted_at' => '2027-04-01 08:00:00',
            'submitted_at' => '2027-04-01 08:00:00', 'updated_at' => '2027-04-02 10:00:00',
        ]);

        self::assertSame(66.67, $stats->rate(1));

        // Older feedback + newer feedback: revision window (7 days default) is measured from the LATEST feedback.
        self::insert('journal_feedback', [
            'journal_id' => $revJournalId, 'reviewer_id' => 4,
            'feedback_text' => 'Góp ý lần 1', 'decision' => 'NEEDS_REVISION',
            'created_at' => '2027-04-02 10:00:00',
        ]);
        self::insert('journal_feedback', [
            'journal_id' => $revJournalId, 'reviewer_id' => 4,
            'feedback_text' => 'Góp ý lần 2', 'decision' => 'NEEDS_REVISION',
            'created_at' => '2027-04-05 12:00:00',
        ]);

        // Inside window: 2027-04-10 <= 2027-04-12 12:00:00
        Clock::fix('2027-04-10 08:00:00');
        self::assertTrue($stats->hasRevisionInTime(1));

        // Exact boundary: 2027-04-12 12:00:00 -> still in time
        Clock::fix('2027-04-12 12:00:00');
        self::assertTrue($stats->hasRevisionInTime(1));

        // 1 second past boundary: 2027-04-12 12:00:01 -> expired!
        Clock::fix('2027-04-12 12:00:01');
        self::assertFalse($stats->hasRevisionInTime(1));
    }

    /** Acceptance Tests 13 & 20: BR-12 role + ownership enforcement on API & web routes, and CSRF. */
    public function testRolesOwnershipAndCsrfProtection(): void
    {
        // Add another lecturer (id 6) and another company + supervisor (company 2, user 7).
        self::insert('users', ['user_id' => 6] + self::user('lec2@example.test', User::LECTURER));
        self::insert('companies', ['company_id' => 2, 'company_name' => 'C2', 'tax_code' => '0202', 'created_at' => '2027-01-05 08:00:00']);
        self::insert('users', [
            'user_id' => 7, 'role' => User::COMPANY_SUPERVISOR, 'company_id' => 2,
            'full_name' => 'Sup 2', 'email' => 'sup2@example.test', 'password_hash' => 'x',
            'created_at' => '2027-01-05 08:00:00',
        ]);

        $jId = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => 'Nhật ký của SV 2',
        ])->payload['data']['journal_id'];

        // Missing CSRF token -> 403 (Test 20).
        $noCsrf = (new App($this->router))->handle(new Request(
            'POST',
            "/api/journals/$jId/submit",
            body: '{}',
            headers: ['content-type' => 'application/json']
        ));
        self::assertSame(403, $noCsrf->status);

        // Unauthorized users (Student 3, Lecturer 6, Company 2 Supervisor 7) -> 403 on API & web (Test 13).
        foreach ([[User::STUDENT, 3, null], [User::LECTURER, 6, null], [User::COMPANY_SUPERVISOR, 7, 2]] as [$role, $uid, $cid]) {
            self::actAs($role, $uid, $cid);
            self::assertSame(403, $this->send('GET', "/api/journals/$jId")->status, "$role get");
            self::assertSame(403, $this->send('GET', '/api/journals/timeline/1')->status, "$role timeline");
            self::assertSame(403, $this->send('PUT', "/api/journals/$jId", ['tasks_completed' => 'hack'])->status, "$role put");
            self::assertSame(403, $this->send('POST', "/api/journals/$jId/submit", [])->status, "$role submit");
            self::assertSame(403, $this->send('DELETE', "/api/journals/$jId")->status, "$role delete");
            self::assertSame(403, $this->send('GET', "/journals/$jId")->status, "$role web detail");
            self::assertSame(403, $this->send('GET', '/journals', query: ['assignment_id' => '1'])->status, "$role web query");
        }

        // Assigned Lecturer 4, Assigned Supervisor 5, and Admin 1 can READ, but CANNOT write/submit/delete.
        foreach ([[User::ADMIN, 1, null], [User::LECTURER, 4, null], [User::COMPANY_SUPERVISOR, 5, 1]] as [$role, $uid, $cid]) {
            self::actAs($role, $uid, $cid);
            self::assertSame(200, $this->send('GET', '/api/journals/assignments')->status, "$role assignments");
            self::assertSame(200, $this->send('GET', '/api/journals/timeline/1')->status, "$role timeline");
            self::assertSame(200, $this->send('GET', "/api/journals/$jId")->status, "$role get");
            self::assertSame(200, $this->send('GET', "/journals/$jId")->status, "$role web detail");
            self::assertSame(403, $this->send('POST', '/api/journals', ['assignment_id' => 1, 'week_number' => 2])->status, "$role post");
            self::assertSame(403, $this->send('PUT', "/api/journals/$jId", ['tasks_completed' => 'x'])->status, "$role put");
            self::assertSame(403, $this->send('POST', "/api/journals/$jId/submit", [])->status, "$role submit");
            self::assertSame(403, $this->send('DELETE', "/api/journals/$jId")->status, "$role delete");
        }

        // Unauthenticated -> 401 on API, 302 redirect to login on web.
        Auth::actAs(null);
        self::assertSame(401, $this->send('GET', '/api/journals')->status);
        self::assertSame(401, $this->send('GET', '/api/journals/timeline/1')->status);
        self::assertSame(302, $this->send('GET', '/journals')->status);
        self::assertSame(302, $this->send('GET', "/journals/$jId")->status);
    }

    public function testTimelinePayloadAndWebScreenRender(): void
    {
        self::actAs(User::STUDENT, 2);
        $jId = $this->send('POST', '/api/journals', [
            'assignment_id' => 1,
            'week_number' => 1,
            'tasks_completed' => 'Tuần 1 hoàn chỉnh',
            'hours_worked' => '40',
        ])->payload['data']['journal_id'];
        $this->send('POST', "/api/journals/$jId/submit", []);

        $timeline = $this->send('GET', '/api/journals/timeline/1');
        self::assertSame(200, $timeline->status, $timeline->body);
        $data = $timeline->payload['data'];

        self::assertSame(13, $data['summary']['total_weeks']);
        self::assertSame(2, $data['summary']['opened_weeks']); // 2027-02-08: weeks 1 and 2 started
        self::assertSame(1, $data['summary']['counted_weeks']);
        self::assertSame(7.69, $data['summary']['journal_rate']); // 1/13 = 7.69%
        self::assertSame('2027-05-11', $data['summary']['closing_date']); // 2027-05-01 + 3 + 7
        self::assertCount(13, $data['weeks']);
        self::assertSame('SUBMITTED', $data['weeks'][0]['display_status']);
        self::assertFalse($data['weeks'][0]['can_edit']);
        self::assertSame('OPEN', $data['weeks'][1]['display_status']);
        self::assertTrue($data['weeks'][1]['can_create']);
        self::assertSame('UPCOMING', $data['weeks'][2]['display_status']);
        self::assertFalse($data['weeks'][2]['can_create']);

        $page = $this->send('GET', '/journals');
        self::assertSame(200, $page->status);
        self::assertStringContainsString('/assets/css/journals.css', $page->body);
        self::assertStringContainsString('/assets/js/modules/journals.js', $page->body);
        self::assertStringContainsString('id="journal-editor-form"', $page->body);

        $detailPage = $this->send('GET', "/journals/$jId");
        self::assertSame(200, $detailPage->status);
        self::assertStringContainsString('data-initial-assignment="1"', $detailPage->body);
        self::assertStringContainsString('data-initial-week="1"', $detailPage->body);
    }

    private static function actAs(string $role, int $id = 1, ?int $companyId = null): void
    {
        Auth::actAs(new User($id, $role, "User $id", "u{$id}@example.test", $companyId));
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
