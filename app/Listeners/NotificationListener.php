<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Core\Clock;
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
use DateInterval;
use DateTimeImmutable;

/**
 * Turns all 11 domain events (plan section 3.2) into in-app notifications
 * using the exact Vietnamese wording defined in docs/notifications.md.
 */
final class NotificationListener
{
    private readonly NotificationRepository $notifications;

    public function __construct(?NotificationRepository $notifications = null)
    {
        $this->notifications = $notifications ?? new NotificationRepository();
    }

    public function handle(object $event): void
    {
        match (true) {
            $event instanceof ApplicationApproved => $this->onApplicationApproved($event),
            $event instanceof ApplicationRejected => $this->onApplicationRejected($event),
            $event instanceof PositionFilled => $this->onPositionFilled($event),
            $event instanceof AssignmentCreated => $this->onAssignmentCreated($event),
            $event instanceof AssignmentChanged => $this->onAssignmentChanged($event),
            $event instanceof AssignmentCancelled => $this->onAssignmentCancelled($event),
            $event instanceof AssignmentIncomplete => $this->onAssignmentIncomplete($event),
            $event instanceof ProposalReviewed => $this->onProposalReviewed($event),
            $event instanceof JournalReviewed => $this->onJournalReviewed($event),
            $event instanceof GradePublished => $this->onGradePublished($event),
            $event instanceof AnnouncementPosted => $this->onAnnouncementPosted($event),
            default => null,
        };
    }

    private function onApplicationApproved(ApplicationApproved $event): void
    {
        $ctx = $this->notifications->findPositionContext($event->positionId);
        $position = (string) ($ctx['position_title'] ?? ('#' . $event->positionId));
        $company = (string) ($ctx['company_name'] ?? 'doanh nghiệp');
        $semester = (string) ($ctx['semester_name'] ?? '');
        $semesterPart = $semester !== '' ? " ({$semester})" : '';

        $message = "Đơn đăng ký vị trí \"{$position}\" tại {$company}{$semesterPart} của bạn đã được duyệt."
            . ' Vui lòng theo dõi thông tin phân công người hướng dẫn (bạn có thể đề xuất giảng viên hướng dẫn trước khi được phân công).';
        $message .= self::optionalClause('Ghi chú của quản trị viên', $event->reviewNote);

        $this->notifications->create(
            $event->studentId,
            'Đơn đăng ký thực tập đã được duyệt',
            $message,
            'APPLICATION',
            "/applications/{$event->applicationId}"
        );
    }

    private function onApplicationRejected(ApplicationRejected $event): void
    {
        $ctx = $this->notifications->findPositionContext($event->positionId);
        $position = (string) ($ctx['position_title'] ?? ('#' . $event->positionId));
        $company = (string) ($ctx['company_name'] ?? 'doanh nghiệp');
        $semester = (string) ($ctx['semester_name'] ?? '');
        $semesterPart = $semester !== '' ? " ({$semester})" : '';

        $message = "Đơn đăng ký vị trí \"{$position}\" tại {$company}{$semesterPart} của bạn không được duyệt."
            . self::optionalClause('Lý do', $event->reviewNote)
            . ' Bạn có thể đăng ký vị trí thực tập khác nếu kỳ vẫn còn mở đăng ký.';

        $this->notifications->create(
            $event->studentId,
            'Đơn đăng ký thực tập bị từ chối',
            $message,
            'APPLICATION',
            "/applications/{$event->applicationId}"
        );
    }

    private function onPositionFilled(PositionFilled $event): void
    {
        $isCompany = $event->scope === PositionFilled::SCOPE_COMPANY;
        $rows = $isCompany
            ? $this->notifications->findPendingByCompanySemester($event->companyId, $event->semesterId)
            : $this->notifications->findPendingByPosition($event->positionId);

        foreach ($rows as $row) {
            $position = (string) $row['position_title'];
            $company = (string) $row['company_name'];
            $semester = (string) $row['semester_name'];
            $applicationId = (int) $row['application_id'];
            $studentId = (int) $row['student_id'];

            if ($isCompany) {
                $title = 'Doanh nghiệp đã đủ chỉ tiêu kỳ thực tập';
                $message = "Công ty {$company} trong kỳ {$semester} hiện đã đủ tổng chỉ tiêu tiếp nhận (ảnh hưởng tới đơn đăng ký vị trí \"{$position}\")."
                    . ' Đơn của bạn vẫn ở trạng thái chờ duyệt (PENDING); bạn nên rút đơn để chọn doanh nghiệp khác hoặc chờ nếu có chỗ trống trở lại.';
            } else {
                $title = 'Vị trí thực tập đã đủ chỉ tiêu';
                $message = "Vị trí \"{$position}\" tại {$company} ({$semester}) hiện đã đủ chỉ tiêu."
                    . ' Đơn của bạn vẫn ở trạng thái chờ duyệt (PENDING); bạn nên rút đơn để chọn vị trí khác hoặc chờ nếu có chỗ trống trở lại.';
            }

            $this->notifications->create($studentId, $title, $message, 'APPLICATION', "/applications/{$applicationId}");
        }
    }

    private function onAssignmentCreated(AssignmentCreated $event): void
    {
        $ctx = $this->assignmentStrings($event->assignmentId);
        $url = "/assignments/{$event->assignmentId}";

        $studentMessage = "Bạn đã được phân công thực tập vị trí \"{$ctx['position']}\" tại {$ctx['company']}"
            . " (từ {$ctx['start']} đến {$ctx['end']})."
            . " Giảng viên hướng dẫn: {$ctx['lecturer']}; người hướng dẫn doanh nghiệp: {$ctx['supervisor']}."
            . self::optionalClause('Lý do chọn giảng viên hướng dẫn', $event->lecturerNote);

        $this->notifications->create(
            $event->studentId,
            'Bạn đã được phân công thực tập',
            $studentMessage,
            'ASSIGNMENT',
            $url
        );

        $this->notifications->create(
            $event->lecturerId,
            'Phân công hướng dẫn sinh viên thực tập mới',
            "Bạn được phân công làm giảng viên hướng dẫn cho sinh viên {$ctx['student']} ({$ctx['code']}) tại {$ctx['company']} — vị trí \"{$ctx['position']}\" (từ {$ctx['start']} đến {$ctx['end']}).",
            'ASSIGNMENT',
            $url
        );

        $this->notifications->create(
            $event->companySupervisorId,
            'Phân công hướng dẫn thực tập sinh mới',
            "Bạn được phân công hướng dẫn sinh viên {$ctx['student']} ({$ctx['code']}) cho vị trí \"{$ctx['position']}\" tại {$ctx['company']} (từ {$ctx['start']} đến {$ctx['end']}). Giảng viên phụ trách: {$ctx['lecturer']}.",
            'ASSIGNMENT',
            $url
        );
    }

    private function onAssignmentChanged(AssignmentChanged $event): void
    {
        $ctx = $this->assignmentStrings($event->assignmentId);
        $url = "/assignments/{$event->assignmentId}";

        if ($event->changeType === AssignmentChanged::CHANGE_REOPENED) {
            $reason = trim((string) ($event->reopenReason ?? ''));
            $message = "Phân công thực tập của sinh viên {$ctx['student']} ({$ctx['code']}) tại {$ctx['company']} — vị trí \"{$ctx['position']}\" đã được mở lại trạng thái Đang thực tập (ACTIVE)."
                . self::optionalClause('Lý do', $reason);

            foreach (array_unique([$event->studentId, $event->lecturerId, $event->companySupervisorId]) as $userId) {
                $this->notifications->create($userId, 'Phân công thực tập đã được mở lại', $message, 'ASSIGNMENT', $url);
            }
            return;
        }

        $summary = trim($event->changeSummary);
        $summaryPart = $summary !== '' ? " ({$summary})" : '';

        $studentMessage = "Phân công thực tập vị trí \"{$ctx['position']}\" tại {$ctx['company']} của bạn đã được cập nhật{$summaryPart}."
            . " Giảng viên hướng dẫn: {$ctx['lecturer']}; người hướng dẫn doanh nghiệp: {$ctx['supervisor']}; thời gian: {$ctx['start']} – {$ctx['end']}."
            . self::optionalClause('Lý do chọn giảng viên hướng dẫn', $event->lecturerNote);
        $this->notifications->create($event->studentId, 'Thông tin phân công thực tập đã được cập nhật', $studentMessage, 'ASSIGNMENT', $url);

        $evaluatorMessage = "Phân công thực tập của sinh viên {$ctx['student']} ({$ctx['code']}) tại {$ctx['company']} — vị trí \"{$ctx['position']}\" đã được cập nhật{$summaryPart}. Thời gian: {$ctx['start']} – {$ctx['end']}.";
        foreach (array_unique([$event->lecturerId, $event->companySupervisorId]) as $userId) {
            $this->notifications->create($userId, 'Thông tin phân công thực tập đã được cập nhật', $evaluatorMessage, 'ASSIGNMENT', $url);
        }

        $replaced = [];
        if ($event->previousLecturerId !== null && $event->previousLecturerId !== $event->lecturerId) {
            $replaced[] = $event->previousLecturerId;
        }
        if ($event->previousCompanySupervisorId !== null && $event->previousCompanySupervisorId !== $event->companySupervisorId) {
            $replaced[] = $event->previousCompanySupervisorId;
        }
        foreach (array_unique($replaced) as $previousId) {
            $this->notifications->create(
                $previousId,
                'Thay đổi phân công hướng dẫn thực tập',
                "Bạn không còn được phân công hướng dẫn sinh viên {$ctx['student']} ({$ctx['code']}) tại {$ctx['company']} ({$ctx['semester']}).",
                'ASSIGNMENT',
                '/assignments'
            );
        }
    }

    private function onAssignmentCancelled(AssignmentCancelled $event): void
    {
        $ctx = $this->assignmentStrings($event->assignmentId);
        $url = "/assignments/{$event->assignmentId}";
        $reason = trim($event->statusNote);

        $this->notifications->create(
            $event->studentId,
            'Phân công thực tập đã bị hủy',
            "Phân công thực tập vị trí \"{$ctx['position']}\" tại {$ctx['company']} ({$ctx['semester']}) của bạn đã bị hủy. Lý do: {$reason}. Vui lòng liên hệ quản trị viên để được hỗ trợ đăng ký lại nếu cần.",
            'ASSIGNMENT',
            $url
        );

        $otherMessage = "Phân công thực tập của sinh viên {$ctx['student']} ({$ctx['code']}) tại {$ctx['company']} — vị trí \"{$ctx['position']}\" ({$ctx['semester']}) đã bị hủy. Lý do: {$reason}.";
        foreach (array_unique([$event->lecturerId, $event->companySupervisorId]) as $userId) {
            $this->notifications->create($userId, 'Phân công thực tập đã bị hủy', $otherMessage, 'ASSIGNMENT', $url);
        }
    }

    private function onAssignmentIncomplete(AssignmentIncomplete $event): void
    {
        $ctx = $this->assignmentStrings($event->assignmentId);
        $url = "/assignments/{$event->assignmentId}";
        $reason = trim($event->statusNote);

        $this->notifications->create(
            $event->studentId,
            'Phân công thực tập bị đánh dấu chưa hoàn thành',
            "Phân công thực tập vị trí \"{$ctx['position']}\" tại {$ctx['company']} ({$ctx['semester']}) của bạn bị đánh dấu chưa hoàn thành (INCOMPLETE). Lý do: {$reason}.",
            'ASSIGNMENT',
            $url
        );

        $otherMessage = "Phân công thực tập của sinh viên {$ctx['student']} ({$ctx['code']}) tại {$ctx['company']} — vị trí \"{$ctx['position']}\" ({$ctx['semester']}) bị đánh dấu chưa hoàn thành (INCOMPLETE). Lý do: {$reason}.";
        foreach (array_unique([$event->lecturerId, $event->companySupervisorId]) as $userId) {
            $this->notifications->create($userId, 'Phân công thực tập bị đánh dấu chưa hoàn thành', $otherMessage, 'ASSIGNMENT', $url);
        }
    }

    private function onProposalReviewed(ProposalReviewed $event): void
    {
        $ctx = $this->notifications->findProposalContext($event->proposalId);
        $company = (string) ($ctx['proposed_company_name'] ?? 'doanh nghiệp đề xuất');
        $position = (string) ($ctx['position_title'] ?? ('#' . $event->proposalId));
        $semester = (string) ($ctx['semester_name'] ?? '');
        $semesterPart = $semester !== '' ? " ({$semester})" : '';
        $url = "/proposals/{$event->proposalId}";

        if ($event->decision === ProposalReviewed::DECISION_APPROVED) {
            $title = 'Đề xuất doanh nghiệp đã được duyệt';
            $message = "Đề xuất công ty \"{$company}\" cho vị trí \"{$position}\"{$semesterPart} của bạn đã được duyệt."
                . ' Hệ thống đã tự động tạo đơn đăng ký ở trạng thái đã duyệt cho bạn.'
                . self::optionalClause('Ghi chú của quản trị viên', $event->reviewNote);
        } elseif ($event->decision === ProposalReviewed::DECISION_NEEDS_INFO) {
            $title = 'Đề xuất doanh nghiệp cần bổ sung thông tin';
            $message = "Đề xuất công ty \"{$company}\" cho vị trí \"{$position}\"{$semesterPart} của bạn cần bổ sung thông tin."
                . self::optionalClause('Yêu cầu từ quản trị viên', $event->reviewNote)
                . ' Vui lòng cập nhật và gửi lại đề xuất.';
        } else {
            $title = 'Đề xuất doanh nghiệp bị từ chối';
            $message = "Đề xuất công ty \"{$company}\" cho vị trí \"{$position}\"{$semesterPart} của bạn không được duyệt."
                . self::optionalClause('Lý do', $event->reviewNote)
                . ' Bạn có thể đăng ký các vị trí đang mở hoặc gửi đề xuất khác nếu kỳ còn trong hạn.';
        }

        $this->notifications->create($event->studentId, $title, $message, 'PROPOSAL', $url);
    }

    private function onJournalReviewed(JournalReviewed $event): void
    {
        $ctx = $this->notifications->findJournalReviewContext($event->assignmentId, $event->reviewerId);
        $reviewer = (string) ($ctx['reviewer_name'] ?? 'giảng viên hướng dẫn');
        $revisionDays = (int) ($ctx['revision_due_days'] ?? 7);
        $url = "/journals/{$event->journalId}";

        if ($event->decision === JournalReviewed::DECISION_APPROVED) {
            $title = "Nhật ký tuần {$event->weekNumber} đã được duyệt";
            $message = "Giảng viên {$reviewer} đã duyệt nhật ký tuần {$event->weekNumber} của bạn."
                . self::optionalClause('Nhận xét', $event->feedbackText);
        } else {
            $dueDate = Clock::now()->add(new DateInterval("P{$revisionDays}D"))->format('d/m/Y');
            $title = "Nhật ký tuần {$event->weekNumber} cần chỉnh sửa";
            $message = "Giảng viên {$reviewer} yêu cầu chỉnh sửa nhật ký tuần {$event->weekNumber} của bạn."
                . self::optionalClause('Nhận xét', $event->feedbackText)
                . " Vui lòng chỉnh sửa và nộp lại trước ngày {$dueDate} (trong vòng {$revisionDays} ngày).";
        }

        $this->notifications->create($event->studentId, $title, $message, 'JOURNAL', $url);
    }

    private function onGradePublished(GradePublished $event): void
    {
        $ctx = $this->notifications->findAssignmentContext($event->assignmentId);
        $semester = (string) ($ctx['semester_name'] ?? '');
        $semesterPart = $semester !== '' ? " kỳ {$semester}" : '';
        $score = number_format($event->finalScore, 2, '.', '');
        $rate = rtrim(rtrim(number_format($event->journalRate, 2, '.', ''), '0'), '.');
        $passLabel = $event->passStatus === GradePublished::PASS_PASSED ? 'Đạt' : 'Không đạt';

        $this->notifications->create(
            $event->studentId,
            'Điểm tổng kết thực tập đã được công bố',
            "Điểm tổng kết thực tập{$semesterPart} của bạn đã được công bố: {$score}/100 — Kết quả: {$passLabel} (tỷ lệ nhật ký: {$rate}%). Vui lòng mở trang kết quả để xem chi tiết.",
            'GRADE',
            '/my-result'
        );
    }

    private function onAnnouncementPosted(AnnouncementPosted $event): void
    {
        $userIds = $this->notifications->findActiveUserIdsByRole($event->targetRole);
        foreach ($userIds as $userId) {
            $this->notifications->create(
                $userId,
                trim($event->title),
                trim($event->message),
                'ANNOUNCEMENT',
                null
            );
        }
    }

    /** @return array{student: string, code: string, lecturer: string, supervisor: string, position: string, company: string, semester: string, start: string, end: string} */
    private function assignmentStrings(int $assignmentId): array
    {
        $ctx = $this->notifications->findAssignmentContext($assignmentId);
        $rawStart = $ctx['actual_start_date'] ?? null;
        $rawEnd = $ctx['actual_end_date'] ?? ($ctx['internship_end_date'] ?? null);

        return [
            'student' => (string) ($ctx['student_name'] ?? 'sinh viên'),
            'code' => (string) ($ctx['student_code'] ?? ''),
            'lecturer' => (string) ($ctx['lecturer_name'] ?? 'giảng viên'),
            'supervisor' => (string) ($ctx['supervisor_name'] ?? 'người hướng dẫn doanh nghiệp'),
            'position' => (string) ($ctx['position_title'] ?? ('#' . $assignmentId)),
            'company' => (string) ($ctx['company_name'] ?? 'doanh nghiệp'),
            'semester' => (string) ($ctx['semester_name'] ?? ''),
            'start' => self::formatDate(is_string($rawStart) ? $rawStart : null),
            'end' => self::formatDate(is_string($rawEnd) ? $rawEnd : null),
        ];
    }

    private static function formatDate(?string $ymd): string
    {
        if ($ymd === null || $ymd === '') {
            return '';
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', substr($ymd, 0, 10));

        return $date !== false ? $date->format('d/m/Y') : $ymd;
    }

    private static function optionalClause(string $label, ?string $value): string
    {
        $clean = trim((string) $value);
        if ($clean === '') {
            return '';
        }
        $suffix = str_ends_with($clean, '.') ? '' : '.';

        return " {$label}: {$clean}{$suffix}";
    }
}
