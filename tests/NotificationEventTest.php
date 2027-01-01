<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Clock;
use App\Core\Database;
use App\Core\EventDispatcher;
use App\Events\AnnouncementPosted;
use App\Events\ApplicationApproved;
use App\Events\ApplicationRejected;
use App\Events\AssignmentCancelled;
use App\Events\AssignmentChanged;
use App\Events\AssignmentCreated;
use App\Events\AssignmentIncomplete;
use App\Events\GradePublished;
use App\Events\JournalReviewed;
use App\Events\PositionFilled;
use App\Events\ProposalReviewed;
use App\Repositories\NotificationRepository;
use RuntimeException;

/**
 * Tests EventDispatcher after-commit semantics and NotificationListener for all 11 events (M3-05, FR-19, BR-18).
 */
final class NotificationEventTest extends SchemaTestCase
{
    private static string $configured;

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
        Clock::fix('2027-01-10 09:00:00');
        EventDispatcher::reset();
        self::$db->query('DELETE FROM notifications');
        self::$db->query('DELETE FROM company_proposals');
        self::$db->query('DELETE FROM internship_applications WHERE application_id > 1');
    }

    protected function tearDown(): void
    {
        Clock::fix(null);
        EventDispatcher::reset();
    }

    public function testTransactionRollbackCancelsDispatchedEvents(): void
    {
        try {
            Database::getInstance()->transaction(static function (): void {
                EventDispatcher::dispatch(new ApplicationApproved(1, 2, 1, 'Tốt'));
                throw new RuntimeException('Force rollback');
            });
            self::fail('Expected RuntimeException');
        } catch (RuntimeException) {
            // Expected rollback.
        }

        self::assertSame([], self::column('SELECT notification_id FROM notifications'));
    }

    public function testTransactionCommitDeliversAfterCommit(): void
    {
        $seenDuringTransaction = null;
        Database::getInstance()->transaction(static function () use (&$seenDuringTransaction): void {
            EventDispatcher::dispatch(new ApplicationApproved(1, 2, 1, 'Chúc mừng'));
            $seenDuringTransaction = (int) Database::getInstance()
                ->query('SELECT COUNT(*) FROM notifications')
                ->fetchColumn();
        });

        self::assertSame(0, $seenDuringTransaction);
        $rows = $this->notificationsFor(2);
        self::assertCount(1, $rows);
        self::assertSame('APPLICATION', $rows[0]['notification_type']);
        self::assertSame('Đơn đăng ký thực tập đã được duyệt', $rows[0]['title']);
        self::assertStringContainsString('Chúc mừng', $rows[0]['message']);
        self::assertSame('/applications/1', $rows[0]['related_url']);
        self::assertSame('2027-01-10 09:00:00', $rows[0]['created_at']);
    }

    public function testApplicationRejectedAndPositionFilledEvents(): void
    {
        $pendingAppId = self::insert('internship_applications', self::application(3, 'PENDING', 1));

        EventDispatcher::dispatch(new ApplicationRejected(1, 2, 1, 'Hồ sơ chưa phù hợp'));
        EventDispatcher::dispatch(new PositionFilled(PositionFilled::SCOPE_POSITION, 1, 1, 1));
        EventDispatcher::dispatch(new PositionFilled(PositionFilled::SCOPE_COMPANY, 1, 1, 1));

        $student2 = $this->notificationsFor(2);
        self::assertCount(1, $student2);
        self::assertStringContainsString('Hồ sơ chưa phù hợp', $student2[0]['message']);

        $student3 = $this->notificationsFor(3);
        self::assertCount(2, $student3);
        self::assertSame("/applications/{$pendingAppId}", $student3[0]['related_url']);
        $titles = array_column($student3, 'title');
        self::assertContains('Vị trí thực tập đã đủ chỉ tiêu', $titles);
        self::assertContains('Doanh nghiệp đã đủ chỉ tiêu kỳ thực tập', $titles);
    }

    public function testAssignmentLifecycleEventsNotifyAllThreeParties(): void
    {
        EventDispatcher::dispatch(new AssignmentCreated(1, 2, 4, 5, 'Giảng viên cũ đã đủ sinh viên'));
        EventDispatcher::dispatch(new AssignmentChanged(
            1, 2, 4, 5, AssignmentChanged::CHANGE_UPDATED, 'Đổi ngày kết thúc', previousLecturerId: 1
        ));
        EventDispatcher::dispatch(new AssignmentChanged(
            1, 2, 4, 5, AssignmentChanged::CHANGE_REOPENED, '', reopenReason: 'Đã bổ sung phiếu điểm'
        ));
        EventDispatcher::dispatch(new AssignmentCancelled(1, 2, 4, 5, 'Sinh viên xin bảo lưu'));
        EventDispatcher::dispatch(new AssignmentIncomplete(1, 2, 4, 5, 'Thiếu đánh giá doanh nghiệp'));

        // Student (2), Lecturer (4), Supervisor (5) each get 5 assignment notifications.
        foreach ([2, 4, 5] as $userId) {
            self::assertCount(5, $this->notificationsFor($userId), "user $userId");
        }
        // Replaced previous lecturer (user 1) gets 1 reassignment notice.
        $replaced = $this->notificationsFor(1);
        self::assertCount(1, $replaced);
        self::assertSame('Thay đổi phân công hướng dẫn thực tập', $replaced[0]['title']);

        $studentMessages = implode("\n", array_column($this->notificationsFor(2), 'message'));
        self::assertStringContainsString('Giảng viên cũ đã đủ sinh viên', $studentMessages);
        self::assertStringContainsString('Đã bổ sung phiếu điểm', $studentMessages);
        self::assertStringContainsString('Sinh viên xin bảo lưu', $studentMessages);
        self::assertStringContainsString('Thiếu đánh giá doanh nghiệp', $studentMessages);
    }

    public function testProposalJournalGradeAndAnnouncementEvents(): void
    {
        $proposalId = self::insert('company_proposals', self::proposal(2));

        EventDispatcher::dispatch(new ProposalReviewed($proposalId, 2, ProposalReviewed::DECISION_NEEDS_INFO, 'Bổ sung mã số thuế'));
        EventDispatcher::dispatch(new JournalReviewed(10, 1, 2, 3, 4, JournalReviewed::DECISION_NEEDS_REVISION, 'Viết rõ kết quả tuần 3'));
        EventDispatcher::dispatch(new GradePublished(1, 1, 2, 85.2, GradePublished::PASS_PASSED, 90.0));
        EventDispatcher::dispatch(new AnnouncementPosted('Thông báo lịch nộp báo cáo', 'Hạn cuối 15/01.', 'STUDENT', 1));

        $student2 = $this->notificationsFor(2);
        self::assertCount(4, $student2);
        $types = array_column($student2, 'notification_type');
        self::assertSame(['ANNOUNCEMENT', 'GRADE', 'JOURNAL', 'PROPOSAL'], $types);

        $byType = [];
        foreach ($student2 as $item) {
            $byType[$item['notification_type']] = $item;
        }
        self::assertStringContainsString('Bổ sung mã số thuế', $byType['PROPOSAL']['message']);
        self::assertStringContainsString('17/01/2027', $byType['JOURNAL']['message']); // 10/01 + 7 days
        self::assertStringContainsString('85.20/100', $byType['GRADE']['message']);
        self::assertStringContainsString('Đạt', $byType['GRADE']['message']);

        // Announcement targeted STUDENT: student 3 gets it, lecturer 4 does not.
        self::assertCount(1, $this->notificationsFor(3));
        self::assertCount(0, $this->notificationsFor(4));
    }

    public function testDeduplicatedRemindersIgnoreDuplicates(): void
    {
        $repo = new NotificationRepository();
        $first = $repo->createDeduplicated(2, 'Nhắc nộp nhật ký tuần 1', 'Vui lòng nộp.', 'REMINDER', 'journal_due:1:1', '/journals');
        $second = $repo->createDeduplicated(2, 'Nhắc nộp nhật ký tuần 1', 'Vui lòng nộp.', 'REMINDER', 'journal_due:1:1', '/journals');
        $otherUser = $repo->createDeduplicated(4, 'Cảnh báo', 'SV thiếu nhật ký.', 'RISK', 'journal_due:1:1', '/compliance/at-risk');

        self::assertNotNull($first);
        self::assertNull($second);
        self::assertNotNull($otherUser);
        self::assertCount(1, $this->notificationsFor(2));
        self::assertCount(1, $this->notificationsFor(4));
    }

    /** @return list<array<string, mixed>> */
    private function notificationsFor(int $userId): array
    {
        return (new NotificationRepository())->searchForUser($userId, null, null, null, 1, 50)['items'];
    }
}
