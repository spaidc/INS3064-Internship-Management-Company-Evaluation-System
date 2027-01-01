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
use App\Repositories\AssignmentRepository;
use App\Repositories\EvaluationRepository;
use App\Repositories\GradeRepository;
use InvalidArgumentException;
use PDOException;

/**
 * Shared business logic for company and lecturer evaluations (FR-21, FR-22, FR-23, BR-08, BR-09).
 */
final class EvaluationService
{
    public const FILTER_STATUSES = ['NOT_STARTED', 'DRAFT', 'SUBMITTED'];

    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;
    private const DUPLICATE_KEY = 1062;

    private EvaluationRepository $evaluations;
    private AssignmentRepository $assignments;
    private GradeRepository $grades;

    public function __construct(
        ?EvaluationRepository $evaluations = null,
        ?AssignmentRepository $assignments = null,
        ?GradeRepository $grades = null
    ) {
        $this->evaluations = $evaluations ?? new EvaluationRepository();
        $this->assignments = $assignments ?? new AssignmentRepository();
        $this->grades = $grades ?? new GradeRepository();
    }

    /**
     * Lists assignments & evaluations visible to the user (Admin sees all; evaluator sees own).
     *
     * @param 'company'|'lecturer' $side
     * @param array<string, string> $query q, semester_id, status, page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(string $side, User $user, array $query): array
    {
        $requiredRole = self::roleForSide($side);
        Policy::authorize($user->role === User::ADMIN || $user->role === $requiredRole);

        $v = new Validator($query);
        $filters = [
            'q' => $v->text('q', 100, required: false),
            'semester_id' => $v->id('semester_id', required: false),
            'status' => $v->oneOf('status', self::FILTER_STATUSES, required: false),
        ];
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        $result = $this->evaluations->search($side, $user, $filters, $page, $perPage);

        return [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * @param 'company'|'lecturer' $side
     * @return array<string, mixed>
     */
    public function get(string $side, User $user, int $evaluationId): array
    {
        self::roleForSide($side);
        $row = $this->evaluations->find($side, $evaluationId) ?? throw self::notFound();
        $this->assignments->findForUser($user, (int) $row['assignment_id']);

        return $row;
    }

    /**
     * Creates a DRAFT evaluation row for an active, ungraded assignment (FR-21/22, BR-08/09).
     *
     * @param 'company'|'lecturer' $side
     * @param array<string, mixed> $input assignment_id, score (optional), comment (optional)
     * @return array<string, mixed>
     */
    public function createDraft(string $side, User $user, array $input): array
    {
        Policy::authorize($user->role === self::roleForSide($side));

        $v = new Validator($input);
        $assignmentId = $v->id('assignment_id');
        $score = $v->decimal('score', 0, 100, required: false);
        $comment = $v->text('comment', 5000, required: false);
        $v->finish();

        $this->assignments->findForUser($user, (int) $assignmentId);
        $formattedScore = $score !== null ? self::formatDecimal($score) : null;
        $now = Clock::now()->format('Y-m-d H:i:s');

        $id = Database::getInstance()->transaction(function () use (
            $side,
            $user,
            $assignmentId,
            $formattedScore,
            $comment,
            $now
        ): int {
            $status = $this->assignments->lockStatus((int) $assignmentId);
            if ($status !== 'ACTIVE') {
                throw new HttpException(
                    409,
                    'Chỉ chấm điểm cho phân công đang hoạt động.',
                    ['assignment_id' => 'NOT_ACTIVE']
                );
            }
            if ($this->grades->exists((int) $assignmentId)) {
                throw new HttpException(
                    409,
                    'Phân công đã có điểm tổng kết nên không thể tạo phiếu đánh giá.',
                    ['assignment_id' => 'GRADED']
                );
            }

            try {
                return $this->evaluations->insert($side, (int) $assignmentId, $user->id, $formattedScore, $comment, $now);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) !== self::DUPLICATE_KEY) {
                    throw $e;
                }
                throw new HttpException(
                    409,
                    'Phân công này đã có phiếu đánh giá.',
                    ['assignment_id' => 'DUPLICATE']
                );
            }
        });

        return $this->evaluations->find($side, $id) ?? throw self::notFound();
    }

    /**
     * Updates an existing DRAFT evaluation owned by the assigned evaluator.
     *
     * @param 'company'|'lecturer' $side
     * @param array<string, mixed> $input score (optional), comment (optional)
     * @return array<string, mixed>
     */
    public function updateDraft(string $side, User $user, int $evaluationId, array $input): array
    {
        Policy::authorize($user->role === self::roleForSide($side));

        $v = new Validator($input);
        $score = $v->decimal('score', 0, 100, required: false);
        $comment = $v->text('comment', 5000, required: false);
        $v->finish();

        $formattedScore = $score !== null ? self::formatDecimal($score) : null;
        $now = Clock::now()->format('Y-m-d H:i:s');

        Database::getInstance()->transaction(function () use (
            $side,
            $user,
            $evaluationId,
            $formattedScore,
            $comment,
            $now
        ): void {
            $old = $this->evaluations->lock($side, $evaluationId) ?? throw self::notFound();
            $assignmentId = (int) $old['assignment_id'];
            $this->assignments->findForUser($user, $assignmentId);
            Policy::authorize((int) $old['evaluator_id'] === $user->id);

            if ($old['status'] !== 'DRAFT') {
                throw new HttpException(
                    409,
                    'Phiếu đánh giá đã gửi nên không thể sửa. Liên hệ Admin nếu cần mở lại.',
                    ['status' => 'SUBMITTED']
                );
            }
            if ($this->assignments->lockStatus($assignmentId) !== 'ACTIVE') {
                throw new HttpException(
                    409,
                    'Chỉ sửa phiếu đánh giá cho phân công đang hoạt động.',
                    ['assignment_id' => 'NOT_ACTIVE']
                );
            }
            if ($this->grades->exists($assignmentId)) {
                throw new HttpException(
                    409,
                    'Phân công đã có điểm tổng kết nên không thể sửa phiếu đánh giá.',
                    ['assignment_id' => 'GRADED']
                );
            }

            $this->evaluations->updateDraft($side, $evaluationId, $formattedScore, $comment, $now);
        });

        return $this->evaluations->find($side, $evaluationId) ?? throw self::notFound();
    }

    /**
     * Deletes a DRAFT evaluation owned by the assigned evaluator.
     *
     * @param 'company'|'lecturer' $side
     */
    public function deleteDraft(string $side, User $user, int $evaluationId): void
    {
        Policy::authorize($user->role === self::roleForSide($side));

        Database::getInstance()->transaction(function () use ($side, $user, $evaluationId): void {
            $old = $this->evaluations->lock($side, $evaluationId) ?? throw self::notFound();
            $this->assignments->findForUser($user, (int) $old['assignment_id']);
            Policy::authorize((int) $old['evaluator_id'] === $user->id);

            if ($old['status'] !== 'DRAFT') {
                throw new HttpException(
                    409,
                    'Phiếu đánh giá đã gửi không thể xóa.',
                    ['status' => 'SUBMITTED']
                );
            }

            $this->evaluations->delete($side, $evaluationId);
        });
    }

    /**
     * Submits a DRAFT evaluation, requiring a valid score 0–100 (FR-23, BR-09).
     *
     * @param 'company'|'lecturer' $side
     * @param array<string, mixed> $input optional score/comment overriding the saved draft
     * @return array<string, mixed>
     */
    public function submit(string $side, User $user, int $evaluationId, array $input = []): array
    {
        Policy::authorize($user->role === self::roleForSide($side));
        $now = Clock::now()->format('Y-m-d H:i:s');

        Database::getInstance()->transaction(function () use ($side, $user, $evaluationId, $input, $now): void {
            $old = $this->evaluations->lock($side, $evaluationId) ?? throw self::notFound();
            $assignmentId = (int) $old['assignment_id'];
            $this->assignments->findForUser($user, $assignmentId);
            Policy::authorize((int) $old['evaluator_id'] === $user->id);

            if ($old['status'] !== 'DRAFT') {
                throw new HttpException(
                    409,
                    'Phiếu đánh giá đã được gửi trước đó.',
                    ['status' => 'SUBMITTED']
                );
            }
            if ($this->assignments->lockStatus($assignmentId) !== 'ACTIVE') {
                throw new HttpException(
                    409,
                    'Chỉ gửi phiếu đánh giá cho phân công đang hoạt động.',
                    ['assignment_id' => 'NOT_ACTIVE']
                );
            }
            if ($this->grades->exists($assignmentId)) {
                throw new HttpException(
                    409,
                    'Phân công đã có điểm tổng kết nên không thể gửi phiếu đánh giá.',
                    ['assignment_id' => 'GRADED']
                );
            }

            $merged = [
                'score' => array_key_exists('score', $input) ? $input['score'] : ($old['score'] ?? ''),
                'comment' => array_key_exists('comment', $input) ? $input['comment'] : ($old['comment'] ?? ''),
            ];
            $v = new Validator($merged);
            $score = $v->decimal('score', 0, 100, required: true);
            $comment = $v->text('comment', 5000, required: false);
            $v->finish();

            $this->evaluations->markSubmitted($side, $evaluationId, self::formatDecimal((string) $score), $comment, $now);
        });

        return $this->evaluations->find($side, $evaluationId) ?? throw self::notFound();
    }

    /**
     * Reopens a SUBMITTED evaluation back to DRAFT (Admin only, BR-09).
     * Deletes an unpublished final_grades row for the assignment; blocks if already published.
     *
     * @param 'company'|'lecturer' $side
     * @return array<string, mixed>
     */
    public function reopen(string $side, User $user, int $evaluationId): array
    {
        self::roleForSide($side);
        Policy::authorize($user->role === User::ADMIN);
        $now = Clock::now()->format('Y-m-d H:i:s');

        Database::getInstance()->transaction(function () use ($side, $evaluationId, $now): void {
            $old = $this->evaluations->lock($side, $evaluationId) ?? throw self::notFound();
            if ($old['status'] !== 'SUBMITTED') {
                throw new HttpException(
                    409,
                    'Chỉ mở lại được phiếu đánh giá đã gửi.',
                    ['status' => 'NOT_SUBMITTED']
                );
            }

            $assignmentId = (int) $old['assignment_id'];
            if ($this->assignments->lockStatus($assignmentId) === 'CANCELLED') {
                throw new HttpException(
                    409,
                    'Không thể mở lại phiếu đánh giá cho phân công đã hủy.',
                    ['assignment_id' => 'CANCELLED']
                );
            }

            $grade = $this->evaluations->lockFinalGrade($assignmentId);
            if ($grade !== null && $grade['published_at'] !== null) {
                throw new HttpException(
                    409,
                    'Điểm tổng kết đã công bố nên không thể mở lại phiếu đánh giá.',
                    ['final_grade' => 'PUBLISHED']
                );
            }
            if ($grade !== null) {
                $this->evaluations->deleteFinalGrade((int) $grade['final_grade_id']);
            }

            $this->evaluations->reopen($side, $evaluationId, $now);
        });

        return $this->evaluations->find($side, $evaluationId) ?? throw self::notFound();
    }

    /**
     * Called by M2 inside the assignment-update transaction when the lecturer or
     * company supervisor changes (BR-08). Removes the previous evaluator's DRAFT
     * evaluation if one exists, while preserving any SUBMITTED evaluation.
     *
     * @param 'company'|'lecturer' $side
     */
    public function evaluatorChanged(int $assignmentId, string $side): void
    {
        self::roleForSide($side);
        $this->evaluations->deleteDraftForAssignment($side, $assignmentId);
    }

    private static function roleForSide(string $side): string
    {
        return match ($side) {
            'company' => User::COMPANY_SUPERVISOR,
            'lecturer' => User::LECTURER,
            default => throw new InvalidArgumentException("Invalid evaluation side: $side"),
        };
    }

    private static function formatDecimal(string $value): string
    {
        $parts = explode('.', $value, 2);
        $whole = (int) $parts[0];
        $frac = str_pad($parts[1] ?? '', 2, '0');
        $hundredths = ($whole * 100) + (int) substr($frac, 0, 2);

        return sprintf('%d.%02d', intdiv($hundredths, 100), $hundredths % 100);
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy phiếu đánh giá.');
    }
}
