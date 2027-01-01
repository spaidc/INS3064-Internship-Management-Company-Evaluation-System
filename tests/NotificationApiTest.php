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
use App\Repositories\NotificationRepository;

/**
 * Tests the notifications REST API and /notifications page (M3-05, FR-19, BR-12).
 */
final class NotificationApiTest extends SchemaTestCase
{
    private static string $configured;

    private Router $router;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::insertBaseRows();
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
        Clock::fix('2027-01-12 10:00:00');
        self::$db->query('DELETE FROM notifications');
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

    public function testUnauthenticatedRequestsReturn401(): void
    {
        Auth::actAs(null);
        self::assertSame(401, $this->send('GET', '/api/notifications')->status);
        self::assertSame(401, $this->send('GET', '/api/notifications/unread-count')->status);
        self::assertSame(401, $this->send('POST', '/api/notifications/1/read')->status);
        self::assertSame(401, $this->send('POST', '/api/notifications/read-all')->status);
        self::assertSame(401, $this->send('DELETE', '/api/notifications/1')->status);
    }

    public function testListFiltersPagingReadAndDeleteForOwner(): void
    {
        $repo = new NotificationRepository();
        $n1 = $repo->create(2, 'Đơn đã duyệt', 'Chi tiết đơn 1', 'APPLICATION', '/applications/1');
        Clock::fix('2027-01-12 11:00:00');
        $n2 = $repo->create(2, 'Nhật ký tuần 1', 'Giảng viên đã duyệt 100%', 'JOURNAL', '/journals/1');
        Clock::fix('2027-01-12 12:00:00');
        $n3 = $repo->create(2, 'Cảnh báo nguy cơ', 'Thiếu 2 nhật ký', 'RISK', '/journals');
        // Another user's notification must never leak into user 2's list.
        $repo->create(3, 'Thông báo riêng của SV 3', 'Không được hiện', 'APPLICATION', '/applications/2');

        self::actAs(2, User::STUDENT);

        $countRes = $this->send('GET', '/api/notifications/unread-count');
        self::assertSame(200, $countRes->status);
        self::assertSame(3, $countRes->payload['data']['unread_count']);

        $all = $this->send('GET', '/api/notifications');
        self::assertSame(200, $all->status);
        self::assertSame([$n3, $n2, $n1], array_column($all->payload['data']['items'], 'notification_id'));
        self::assertSame(3, $all->payload['data']['total']);
        self::assertSame(3, $all->payload['data']['unread_count']);

        // Search (including literal % escaping) & filter by type.
        $percent = $this->send('GET', '/api/notifications', query: ['q' => '%']);
        self::assertSame([$n2], array_column($percent->payload['data']['items'], 'notification_id'));

        $riskOnly = $this->send('GET', '/api/notifications', query: ['type' => 'RISK']);
        self::assertSame([$n3], array_column($riskOnly->payload['data']['items'], 'notification_id'));

        // Mark one read.
        $readRes = $this->send('POST', "/api/notifications/{$n2}/read");
        self::assertSame(200, $readRes->status);
        self::assertTrue($readRes->payload['data']['notification']['is_read']);
        self::assertSame(2, $readRes->payload['data']['unread_count']);

        $unreadOnly = $this->send('GET', '/api/notifications', query: ['is_read' => '0']);
        self::assertSame([$n3, $n1], array_column($unreadOnly->payload['data']['items'], 'notification_id'));

        // Mark all read.
        $readAllRes = $this->send('POST', '/api/notifications/read-all');
        self::assertSame(200, $readAllRes->status);
        self::assertSame(2, $readAllRes->payload['data']['updated']);
        self::assertSame(0, $readAllRes->payload['data']['unread_count']);

        // Delete own notification.
        $delRes = $this->send('DELETE', "/api/notifications/{$n1}");
        self::assertSame(200, $delRes->status);
        self::assertSame(404, $this->send('DELETE', "/api/notifications/{$n1}")->status);
        self::assertSame(404, $this->send('POST', "/api/notifications/{$n1}/read")->status);
    }

    /** BR-12: even Admin cannot mark read or delete another user's personal notification. */
    public function testOwnershipCheckReturns403ForAnotherUsersNotification(): void
    {
        $repo = new NotificationRepository();
        $studentNotifId = $repo->create(2, 'Thông báo SV 2', 'Nội dung', 'APPLICATION', '/applications/1');

        foreach ([[3, User::STUDENT], [4, User::LECTURER], [5, User::COMPANY_SUPERVISOR], [1, User::ADMIN]] as [$uid, $role]) {
            self::actAs($uid, $role);
            self::assertSame(403, $this->send('POST', "/api/notifications/{$studentNotifId}/read")->status, $role);
            self::assertSame(403, $this->send('DELETE', "/api/notifications/{$studentNotifId}")->status, $role);
        }

        // Still intact and unread for Student 2.
        $saved = $repo->find($studentNotifId);
        self::assertNotNull($saved);
        self::assertFalse($saved['is_read']);
    }

    public function testInvalidFilterParametersReturn422(): void
    {
        self::actAs(2, User::STUDENT);
        foreach ([
            ['is_read' => 'yes'],
            ['type' => 'INVALID_TYPE'],
            ['page' => '0'],
            ['per_page' => '101'],
        ] as $query) {
            self::assertSame(422, $this->send('GET', '/api/notifications', query: $query)->status, json_encode($query));
        }
    }

    public function testMissingCsrfTokenReturns403(): void
    {
        $id = (new NotificationRepository())->create(2, 'Test', 'Body', 'REMINDER');
        self::actAs(2, User::STUDENT);

        $noCsrf = (new App($this->router))->handle(new Request(
            'POST',
            "/api/notifications/{$id}/read",
            body: '{}',
            headers: ['content-type' => 'application/json']
        ));
        self::assertSame(403, $noCsrf->status);
    }

    public function testNotificationsPageLoadsForEveryLoggedInRole(): void
    {
        foreach ([[1, User::ADMIN], [2, User::STUDENT], [4, User::LECTURER], [5, User::COMPANY_SUPERVISOR]] as [$uid, $role]) {
            self::actAs($uid, $role);
            $page = $this->send('GET', '/notifications');
            self::assertSame(200, $page->status, $role);
            self::assertStringContainsString('id="notification-bell"', $page->body, $role);
            self::assertStringContainsString('/assets/js/modules/notifications.js', $page->body, $role);
        }
    }

    private static function actAs(int $id, string $role): void
    {
        Auth::actAs(new User($id, $role, 'User ' . $id, "u{$id}@example.test", $role === User::COMPANY_SUPERVISOR ? 1 : null));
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
