<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Clock;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Validator;
use App\Models\User;
use App\Policies\Policy;
use App\Repositories\ApplicationRepository;
use App\Repositories\QuotaRepository;
use DateTimeImmutable;

/**
 * Registering for an internship position (FR-08, FR-09, FR-12, FR-32).
 *
 * Every write runs every check with its own reason (BR-01, BR-02, BR-04, BR-13, BR-14,
 * BR-24) and, where a place is taken, the quota (BR-03). The checks share one transaction
 * in which every read uses FOR UPDATE, in the lock order of spec 5.4.
 */
final class ApplicationService
{
    public const STATUSES = ['PENDING', 'APPROVED', 'REJECTED', 'WITHDRAWN', 'CANCELLED'];

    private const MESSAGE_MAX = 2000;

    private readonly ApplicationRepository $applications;

    public function __construct()
    {
        $this->applications = new ApplicationRepository();
    }

    /**
     * FR-09: a student registers for a position. Only in the registration period (BR-02);
     * after it closes they ask the school to register for them (FR-12).
     *
     * @param array<string, mixed> $input position_id, application_message
     * @return array<string, mixed> the new application
     */
    public function submit(User $user, array $input): array
    {
        Policy::authorize($user->role === User::STUDENT);
        $v = new Validator($input);
        $positionId = $v->id('position_id');
        $message = $v->text('application_message', self::MESSAGE_MAX, required: false);
        $v->finish();

        $id = $this->place($user->id, $positionId, $user->id, $message, null, Clock::now());

        return $this->get($user, $id);
    }

    /**
     * FR-32, BR-14: the school registers a student into a position. It runs the same checks;
     * only the deadline is relaxed, and then a late_reason is required (BR-24).
     *
     * @param array<string, mixed> $input student_id, position_id, application_message, late_reason
     * @return array<string, mixed> the new application
     */
    public function register(User $user, array $input): array
    {
        Policy::authorize($user->role === User::ADMIN);
        $v = new Validator($input);
        $studentId = $v->id('student_id');
        $positionId = $v->id('position_id');
        $message = $v->text('application_message', self::MESSAGE_MAX, required: false);
        $lateReason = $v->text('late_reason', self::MESSAGE_MAX, required: false);
        if ($studentId !== null && $studentId === $user->id) {
            $v->error('student_id', 'Không thể tự đăng ký thay cho chính mình.');
        }
        $v->finish();

        $id = $this->place($studentId, $positionId, $user->id, $message, $lateReason, Clock::now());

        return $this->get($user, $id);
    }

    /**
     * BR-15: creates an application that is already APPROVED, for approving a company proposal.
     * Returns the new application_id.
     *
     * Runs every check of a normal application (BR-01, BR-03, BR-04, BR-13). Only the
     * registration period (BR-02) is checked against $proposedAt instead of now.
     * A refusal is an HttpException whose message gives the reason.
     *
     * Call it inside Database::transaction(), after the position and its programs are
     * saved, and before company_proposals is locked (spec 5.4).
     *
     * @param int $approvedBy user_id of the Admin; the student counts as the submitter
     * @param DateTimeImmutable $proposedAt company_proposals.submitted_at
     */
    public function createApproved(
        int $studentId,
        int $positionId,
        int $approvedBy,
        DateTimeImmutable $proposedAt,
    ): int {
        return $this->place($studentId, $positionId, $studentId, null, null, $proposedAt, $approvedBy);
    }

    /**
     * One application the user may see (BR-12): a student only their own, Admin any.
     *
     * @return array<string, mixed>
     */
    public function get(User $user, int $id): array
    {
        $application = $this->applications->find($id) ?? throw self::notFound();
        Policy::authorize($user->role === User::ADMIN || $application['student_id'] === $user->id);

        return $application;
    }

    /**
     * A student sees their own applications, Admin sees all (BR-12, FR-09).
     *
     * @param array<string, string> $query semester_id, status, page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(User $user, array $query): array
    {
        Policy::authorize($user->role === User::ADMIN || $user->role === User::STUDENT);
        $v = new Validator($query);
        $semesterId = $v->id('semester_id', required: false);
        $status = $v->oneOf('status', self::STATUSES, required: false);
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, 100, required: false) ?? 20;
        $v->finish();

        $studentId = $user->role === User::ADMIN ? null : $user->id;

        return $this->applications->list($studentId, $semesterId, $status, $page, $perPage)
            + ['page' => $page, 'per_page' => $perPage];
    }

    /**
     * The shared body of submit, register and createApproved. $approvedBy is null for a
     * PENDING application and the Admin's id for one that is approved at once (BR-15).
     */
    private function place(
        ?int $studentId,
        ?int $positionId,
        int $submittedBy,
        ?string $message,
        ?string $lateReason,
        DateTimeImmutable $at,
        ?int $approvedBy = null,
    ): int {
        // A validation error surfaced here, so submit() and register() both report it the same way.
        if ($studentId === null || $positionId === null) {
            throw new HttpException(422, 'Vui lòng kiểm tra lại thông tin đã nhập.', [
                'student_id' => $studentId === null ? 'REQUIRED' : '',
                'position_id' => $positionId === null ? 'REQUIRED' : '',
            ]);
        }
        $byAdmin = $submittedBy !== $studentId;
        // Read the position's company and semester before the transaction, so the quota is
        // locked before the position (spec 5.4).
        $refs = $this->applications->positionRefs($positionId) ?? throw self::positionNotFound();

        return Database::getInstance()->transaction(
            function () use ($studentId, $positionId, $submittedBy, $message, $lateReason, $at, $approvedBy, $byAdmin, $refs): int {
                // Lock order: student_profiles, company_semester_quotas, positions, applications.
                $student = $this->applications->lockStudent($studentId)
                    ?? throw new HttpException(422, 'Không tìm thấy sinh viên.', ['student_id' => 'NOT_FOUND']);
                $quota = (new QuotaRepository())->lock($refs['company_id'], $refs['semester_id']);
                $position = $this->applications->lockPosition($positionId) ?? throw self::positionNotFound();
                $companyId = (int) $position['company_id'];
                $semesterId = (int) $position['semester_id'];

                $this->checkEligibility($student);
                $this->checkProgram($student, $positionId);
                $this->checkPosition($position, $companyId);
                $this->checkTiming($position, $semesterId, $at, $byAdmin, $approvedBy !== null, $lateReason);
                $this->checkDuplicate($studentId, $semesterId);
                $this->checkCapacity($position, $companyId, $semesterId, $quota);

                return $this->applications->insert([
                    'student_id' => $studentId,
                    'position_id' => $positionId,
                    'submitted_by' => $submittedBy,
                    'application_message' => $message,
                    'late_reason' => $byAdmin ? $lateReason : null,
                    'status' => $approvedBy === null ? 'PENDING' : 'APPROVED',
                    'applied_at' => $at->format('Y-m-d H:i:s'),
                    'reviewed_by' => $approvedBy,
                    'reviewed_at' => $approvedBy === null ? null : Clock::now()->format('Y-m-d H:i:s'),
                ]);
            }
        );
    }

    /** BR-01: only an eligible student may register. @param array{internship_eligible: int} $student */
    private function checkEligibility(array $student): void
    {
        if ((int) $student['internship_eligible'] !== 1) {
            throw new HttpException(409, 'Sinh viên chưa đủ điều kiện thực tập.', ['student_id' => 'NOT_ELIGIBLE']);
        }
    }

    /** BR-13: the student's program must be one the position accepts. Nobody skips it, Admin included. */
    private function checkProgram(array $student, int $positionId): void
    {
        if (!in_array((int) $student['program_id'], $this->applications->positionPrograms($positionId), true)) {
            throw new HttpException(
                409,
                'Ngành của sinh viên không nằm trong các ngành mà vị trí chấp nhận.',
                ['position_id' => 'PROGRAM_MISMATCH']
            );
        }
    }

    /** Part of FR-08: the position must be open and its company still active. */
    private function checkPosition(array $position, int $companyId): void
    {
        if ($position['status'] !== 'OPEN') {
            throw new HttpException(409, 'Vị trí hiện không nhận đăng ký.', ['position_id' => 'NOT_OPEN']);
        }
        if ($this->applications->companyStatus($companyId) === 'INACTIVE') {
            throw new HttpException(409, 'Công ty đã ngừng hợp tác nên không nhận đăng ký.', ['position_id' => 'COMPANY_INACTIVE']);
        }
    }

    /**
     * BR-02 and BR-24. Inside the registration period anyone eligible may register. Outside
     * it only the school may, with a late_reason, while the semester is still ACTIVE and the
     * internship has not ended; BR-15 uses $proposedAt and never needs a reason.
     *
     * @param array<string, mixed> $position the locked position row
     */
    private function checkTiming(
        array $position,
        int $semesterId,
        DateTimeImmutable $at,
        bool $byAdmin,
        bool $fromProposal,
        ?string $lateReason,
    ): void {
        $semester = $this->applications->semester($semesterId)
            ?? throw new HttpException(409, 'Kỳ thực tập không tồn tại.', ['semester_id' => 'NOT_FOUND']);
        $now = $at->format('Y-m-d H:i:s');
        $inWindow = $semester['status'] === 'ACTIVE'
            && $now >= $semester['registration_open_at']
            && $now <= $semester['registration_close_at']
            && $now <= $position['application_deadline'];
        if ($inWindow || $fromProposal) {
            if ($fromProposal && !$inWindow) {
                throw new HttpException(409, 'Đề xuất nằm ngoài thời gian đăng ký của kỳ.', ['semester_id' => 'CLOSED']);
            }
            return;
        }
        if (!$byAdmin) {
            throw new HttpException(
                409,
                'Đã hết thời gian đăng ký. Vui lòng liên hệ nhà trường để được đăng ký thay.',
                ['position_id' => 'REGISTRATION_CLOSED']
            );
        }
        // BR-24: a late registration by the school.
        if ($lateReason === null) {
            throw new HttpException(422, 'Đăng ký thay ngoài hạn phải ghi lý do.', ['late_reason' => 'REQUIRED']);
        }
        if ($semester['status'] !== 'ACTIVE' || $at->format('Y-m-d') > $semester['internship_end_date']) {
            throw new HttpException(
                409,
                'Kỳ thực tập đã đóng hoặc đã kết thúc nên không đăng ký thay được.',
                ['semester_id' => 'CLOSED']
            );
        }
    }

    /** BR-04: at most one PENDING or APPROVED application per student per semester. */
    private function checkDuplicate(int $studentId, int $semesterId): void
    {
        if ($this->applications->lockHasOpenApplication($studentId, $semesterId)) {
            throw new HttpException(
                409,
                'Sinh viên đã có một đơn đang chờ duyệt hoặc đã được duyệt trong kỳ này.',
                ['student_id' => 'DUPLICATE']
            );
        }
    }

    /**
     * BR-03, FR-08: the position must have a free place, and the company must not be at its
     * quota for the semester. A missing quota row means only the position capacity applies.
     *
     * @param array<string, mixed> $position the locked position row
     * @param array<string, mixed>|null $quota the locked quota row
     */
    private function checkCapacity(array $position, int $companyId, int $semesterId, ?array $quota): void
    {
        if ($this->applications->lockApprovedForPosition((int) $position['position_id']) >= (int) $position['capacity']) {
            throw new HttpException(409, 'Vị trí đã đủ chỉ tiêu.', ['position_id' => 'FULL']);
        }
        if ($quota !== null
            && $this->applications->lockApprovedForCompany($companyId, $semesterId) >= (int) $quota['max_interns']) {
            throw new HttpException(409, 'Công ty đã đủ chỉ tiêu trong kỳ này.', ['position_id' => 'COMPANY_FULL']);
        }
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy đơn đăng ký.');
    }

    private static function positionNotFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy vị trí thực tập.');
    }
}
