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
use App\Repositories\GradeRepository;
use App\Repositories\JournalRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use PDOException;

/**
 * Weekly journal workflow and timeline rules (FR-16; BR-06, BR-07, BR-12, BR-23).
 *
 * Uses Clock::now() exclusively so deadline tests can control time deterministically.
 */
final class JournalService
{
    public const STATUSES = ['DRAFT', 'SUBMITTED', 'NEEDS_REVISION', 'APPROVED'];
    public const ASSIGNMENT_STATUSES = ['ACTIVE', 'COMPLETED', 'INCOMPLETE', 'CANCELLED'];

    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;
    private const MAX_TEXT = 5000;

    private JournalRepository $journals;
    private AssignmentRepository $assignments;
    private GradeRepository $grades;
    private JournalCalendar $calendar;
    private JournalStats $stats;

    public function __construct(
        ?JournalRepository $journals = null,
        ?AssignmentRepository $assignments = null,
        ?GradeRepository $grades = null,
        ?JournalCalendar $calendar = null,
        ?JournalStats $stats = null
    ) {
        $this->journals = $journals ?? new JournalRepository();
        $this->assignments = $assignments ?? new AssignmentRepository();
        $this->grades = $grades ?? new GradeRepository();
        $this->calendar = $calendar ?? new JournalCalendar();
        $this->stats = $stats ?? new JournalStats($this->journals, $this->calendar);
    }

    /**
     * Lists accessible assignments with journal completion metrics for the /journals selector.
     *
     * @param array<string, string> $query q, semester_id, status
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listAssignments(User $user, array $query): array
    {
        $v = new Validator($query);
        $filters = [
            'q' => $v->text('q', 100, required: false),
            'semester_id' => $v->id('semester_id', required: false),
            'status' => $v->oneOf('status', self::ASSIGNMENT_STATUSES, required: false),
        ];
        $v->finish();

        $rows = $this->journals->listAccessibleAssignments($user, $filters);
        $today = self::today();
        $items = [];

        foreach ($rows as $ctx) {
            $assignmentId = (int) $ctx['assignment_id'];
            $schedule = $this->scheduleInfo($ctx);
            $existing = $this->journals->findByAssignment($assignmentId);
            $byWeek = [];
            foreach ($existing as $j) {
                $byWeek[(int) $j['week_number']] = $j;
            }

            $openedWeeks = 0;
            $countedWeeks = 0;
            $missingWeeks = 0;
            $needsRevision = 0;
            $draftCount = 0;
            $submittedCount = 0;
            $approvedCount = 0;

            for ($w = 1; $w <= $schedule['total_weeks']; $w++) {
                $dates = $this->calendar->weekDates($schedule['start'], $schedule['end'], $w);
                $due = $this->calendar->dueDate($schedule['start'], $schedule['end'], $w, $schedule['grace_days']);
                if ($today >= $dates['start']) {
                    $openedWeeks++;
                }

                $journal = $byWeek[$w] ?? null;
                if ($journal !== null) {
                    $st = (string) $journal['status'];
                    if ($st === 'APPROVED') {
                        $approvedCount++;
                        $countedWeeks++;
                    } elseif ($st === 'SUBMITTED') {
                        $submittedCount++;
                        $countedWeeks++;
                    } elseif ($st === 'NEEDS_REVISION') {
                        $needsRevision++;
                    } elseif ($st === 'DRAFT') {
                        $draftCount++;
                        if ($today > $due) {
                            $missingWeeks++;
                        }
                    }
                } elseif ($today > $due) {
                    $missingWeeks++;
                }
            }

            $rate = $schedule['total_weeks'] > 0
                ? min(100.0, round(($countedWeeks / $schedule['total_weeks']) * 100, 2))
                : 0.0;

            $items[] = [
                'assignment_id' => $assignmentId,
                'assignment_status' => $ctx['assignment_status'],
                'student_id' => $ctx['student_id'],
                'student_code' => $ctx['student_code'],
                'student_name' => $ctx['student_name'],
                'program_code' => $ctx['program_code'],
                'company_name' => $ctx['company_name'],
                'position_title' => $ctx['position_title'],
                'semester_id' => $ctx['semester_id'],
                'semester_name' => $ctx['semester_name'],
                'lecturer_id' => $ctx['lecturer_id'],
                'lecturer_name' => $ctx['lecturer_name'],
                'actual_start_date' => $ctx['actual_start_date'],
                'effective_end_date' => $schedule['end']->format('Y-m-d'),
                'total_weeks' => $schedule['total_weeks'],
                'opened_weeks' => $openedWeeks,
                'counted_weeks' => $countedWeeks,
                'journal_rate' => $rate,
                'min_journal_rate' => (float) $ctx['min_journal_rate'],
                'draft_count' => $draftCount,
                'submitted_count' => $submittedCount,
                'approved_count' => $approvedCount,
                'needs_revision_count' => $needsRevision,
                'missing_count' => $missingWeeks,
                'can_write' => $user->role === User::STUDENT
                    && (int) $ctx['student_id'] === $user->id
                    && $ctx['assignment_status'] === 'ACTIVE'
                    && !$this->grades->exists($assignmentId),
            ];
        }

        return [
            'items' => $items,
            'total' => count($items),
        ];
    }

    /**
     * Searches weekly journals visible to the current user (FR-26, BR-12).
     *
     * @param array<string, string> $query assignment_id, semester_id, status, q, page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(User $user, array $query): array
    {
        $v = new Validator($query);
        $filters = [
            'assignment_id' => $v->id('assignment_id', required: false),
            'semester_id' => $v->id('semester_id', required: false),
            'status' => $v->oneOf('status', self::STATUSES, required: false),
            'q' => $v->text('q', 100, required: false),
        ];
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        if ($filters['assignment_id'] !== null) {
            $this->assignments->findForUser($user, $filters['assignment_id']);
        }

        $result = $this->journals->search($user, $filters, $page, $perPage);
        $items = [];
        foreach ($result['items'] as $row) {
            $items[] = $this->attachScheduleMeta($row);
        }

        return [
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Builds the full week-by-week timeline for one assignment (FR-16, spec 5.2, BR-12).
     *
     * @return array<string, mixed>
     */
    public function timeline(User $user, int $assignmentId): array
    {
        $this->assignments->findForUser($user, $assignmentId);
        $ctx = $this->journals->findAssignmentContext($assignmentId)
            ?? throw new NotFoundException('Không tìm thấy phân công thực tập.');

        $schedule = $this->scheduleInfo($ctx);
        $isGraded = $this->grades->exists($assignmentId);
        $isOwnerStudent = $user->role === User::STUDENT && (int) $ctx['student_id'] === $user->id;
        $assignmentWritable = $isOwnerStudent && $ctx['assignment_status'] === 'ACTIVE' && !$isGraded;

        $existing = $this->journals->findByAssignment($assignmentId);
        $journalIds = array_map(static fn (array $r): int => (int) $r['journal_id'], $existing);
        $feedbackMap = $this->journals->findFeedbackByJournalIds($journalIds);

        $byWeek = [];
        foreach ($existing as $row) {
            $byWeek[(int) $row['week_number']] = $row;
        }

        $today = self::today();
        $now = Clock::now();
        $revisionDueDays = max(0, (int) $ctx['revision_due_days']);
        $weeks = [];
        $openedWeeks = 0;
        $countedWeeks = 0;
        $counts = [
            'APPROVED' => 0,
            'SUBMITTED' => 0,
            'NEEDS_REVISION' => 0,
            'DRAFT' => 0,
            'OVERDUE' => 0,
            'OPEN' => 0,
            'UPCOMING' => 0,
        ];

        for ($w = 1; $w <= $schedule['total_weeks']; $w++) {
            $dates = $this->calendar->weekDates($schedule['start'], $schedule['end'], $w);
            $due = $this->calendar->dueDate($schedule['start'], $schedule['end'], $w, $schedule['grace_days']);
            $final = $this->calendar->finalDate(
                $schedule['start'],
                $schedule['end'],
                $w,
                $schedule['grace_days'],
                $schedule['late_days']
            );

            $hasStarted = $today >= $dates['start'];
            $isEnded = $today > $dates['end'];
            $isPastDue = $today > $due;
            $isPastFinal = $today > $final;
            if ($hasStarted) {
                $openedWeeks++;
            }

            $journal = $byWeek[$w] ?? null;
            $isLate = false;
            $revisionDueAt = null;
            $isRevisionOverdue = false;

            if ($journal !== null) {
                $jId = (int) $journal['journal_id'];
                $feedback = $feedbackMap[$jId] ?? [];
                $journal['feedback'] = $feedback;

                if ($journal['first_submitted_at'] !== null) {
                    $firstDate = substr((string) $journal['first_submitted_at'], 0, 10);
                    $isLate = $firstDate > $due->format('Y-m-d');
                }
                $journal['is_late'] = $isLate;

                if ($journal['status'] === 'NEEDS_REVISION') {
                    $anchorRaw = $feedback[0]['created_at'] ?? $journal['updated_at'];
                    if (is_string($anchorRaw) && $anchorRaw !== '') {
                        $anchor = self::parseDateTime($anchorRaw);
                        $revDeadline = $revisionDueDays === 0
                            ? $anchor
                            : $anchor->add(new DateInterval("P{$revisionDueDays}D"));
                        $revisionDueAt = $revDeadline->format('Y-m-d H:i:s');
                        $isRevisionOverdue = $now > $revDeadline;
                    }
                }
                $journal['revision_due_at'] = $revisionDueAt;
                $journal['is_revision_overdue'] = $isRevisionOverdue;
            }

            $hasEverSubmitted = $journal !== null && $journal['first_submitted_at'] !== null;
            $isMissing = !$hasEverSubmitted && $isPastDue;
            $isPermanentlyMissing = !$hasEverSubmitted && $isPastFinal;

            if ($journal !== null) {
                $st = (string) $journal['status'];
                if ($st === 'APPROVED' || $st === 'SUBMITTED') {
                    $countedWeeks++;
                    $displayStatus = $st;
                    $counts[$st]++;
                } elseif ($st === 'NEEDS_REVISION') {
                    $displayStatus = 'NEEDS_REVISION';
                    $counts['NEEDS_REVISION']++;
                } elseif ($isPastFinal) {
                    $displayStatus = 'OVERDUE';
                    $counts['OVERDUE']++;
                } else {
                    $displayStatus = 'DRAFT';
                    $counts['DRAFT']++;
                }
            } elseif (!$hasStarted) {
                $displayStatus = 'UPCOMING';
                $counts['UPCOMING']++;
            } elseif ($isPastFinal) {
                $displayStatus = 'OVERDUE';
                $counts['OVERDUE']++;
            } else {
                $displayStatus = 'OPEN';
                $counts['OPEN']++;
            }

            $canCreate = $assignmentWritable && $journal === null && $hasStarted && !$isPastFinal;
            $canEdit = $assignmentWritable
                && $journal !== null
                && (
                    $journal['status'] === 'NEEDS_REVISION'
                    || ($journal['status'] === 'DRAFT' && !$isPastFinal)
                );
            $canSubmit = $canEdit;
            $canDelete = $assignmentWritable && $journal !== null && $journal['status'] === 'DRAFT';

            $weeks[] = [
                'week_number' => $w,
                'start_date' => $dates['start']->format('Y-m-d'),
                'end_date' => $dates['end']->format('Y-m-d'),
                'due_date' => $due->format('Y-m-d'),
                'final_date' => $final->format('Y-m-d'),
                'has_started' => $hasStarted,
                'is_ended' => $isEnded,
                'is_past_due' => $isPastDue,
                'is_past_final' => $isPastFinal,
                'is_late' => $isLate,
                'is_missing' => $isMissing,
                'is_permanently_missing' => $isPermanentlyMissing,
                'display_status' => $displayStatus,
                'can_create' => $canCreate,
                'can_edit' => $canEdit,
                'can_submit' => $canSubmit,
                'can_delete' => $canDelete,
                'journal' => $journal,
            ];
        }

        $rate = $schedule['total_weeks'] > 0
            ? min(100.0, round(($countedWeeks / $schedule['total_weeks']) * 100, 2))
            : 0.0;

        return [
            'assignment' => [
                'assignment_id' => $assignmentId,
                'assignment_status' => $ctx['assignment_status'],
                'student_id' => $ctx['student_id'],
                'student_code' => $ctx['student_code'],
                'student_name' => $ctx['student_name'],
                'program_code' => $ctx['program_code'],
                'program_name' => $ctx['program_name'],
                'company_id' => $ctx['company_id'],
                'company_name' => $ctx['company_name'],
                'position_id' => $ctx['position_id'],
                'position_title' => $ctx['position_title'],
                'semester_id' => $ctx['semester_id'],
                'semester_name' => $ctx['semester_name'],
                'semester_status' => $ctx['semester_status'],
                'lecturer_id' => $ctx['lecturer_id'],
                'lecturer_name' => $ctx['lecturer_name'],
                'company_supervisor_id' => $ctx['company_supervisor_id'],
                'company_supervisor_name' => $ctx['company_supervisor_name'],
                'objectives' => $ctx['objectives'],
                'actual_start_date' => $ctx['actual_start_date'],
                'actual_end_date' => $ctx['actual_end_date'],
                'effective_end_date' => $schedule['end']->format('Y-m-d'),
                'journal_grace_days' => $schedule['grace_days'],
                'journal_late_days' => $schedule['late_days'],
                'revision_due_days' => $revisionDueDays,
                'min_journal_rate' => (float) $ctx['min_journal_rate'],
                'is_graded' => $isGraded,
                'can_write' => $assignmentWritable,
            ],
            'summary' => [
                'today' => $today->format('Y-m-d'),
                'total_weeks' => $schedule['total_weeks'],
                'opened_weeks' => $openedWeeks,
                'counted_weeks' => $countedWeeks,
                'journal_rate' => $rate,
                'min_journal_rate' => (float) $ctx['min_journal_rate'],
                'meets_min_rate' => $rate >= (float) $ctx['min_journal_rate'],
                'closing_date' => $schedule['closing_date']->format('Y-m-d'),
                'has_revision_in_time' => $this->stats->hasRevisionInTime($assignmentId),
                'counts' => $counts,
            ],
            'weeks' => $weeks,
        ];
    }

    /**
     * One journal detail with schedule metadata and feedback history (BR-12).
     *
     * @return array<string, mixed>
     */
    public function get(User $user, int $journalId): array
    {
        $row = $this->journals->find($journalId) ?? throw self::notFound();
        $assignmentId = (int) $row['assignment_id'];
        $this->assignments->findForUser($user, $assignmentId);

        $ctx = $this->journals->findAssignmentContext($assignmentId)
            ?? throw new NotFoundException('Không tìm thấy phân công thực tập.');

        return $this->hydrateJournal($row, $ctx);
    }

    /**
     * Creates a DRAFT weekly journal for a started, non-expired week (FR-16, BR-06, BR-07, BR-23).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function createDraft(User $user, array $input): array
    {
        Policy::authorize($user->role === User::STUDENT);

        $v = new Validator($input);
        $assignmentId = $v->id('assignment_id');
        $weekNumber = $v->int('week_number', 1, 520);
        $tasksCompleted = $v->text('tasks_completed', self::MAX_TEXT, required: false);
        $hoursWorked = $v->decimal('hours_worked', 0, 168, required: false);
        $learningOutcomes = $v->text('learning_outcomes', self::MAX_TEXT, required: false);
        $challenges = $v->text('challenges', self::MAX_TEXT, required: false);
        $nextWeekPlan = $v->text('next_week_plan', self::MAX_TEXT, required: false);
        $v->finish();

        $assignment = $this->assignments->findForUser($user, (int) $assignmentId);
        Policy::authorize((int) $assignment['student_id'] === $user->id);

        $ctx = $this->journals->findAssignmentContext((int) $assignmentId)
            ?? throw new NotFoundException('Không tìm thấy phân công thực tập.');

        $this->assertWeekWindow((int) $weekNumber, $ctx, requireWithinFinalDeadline: true);

        $formattedHours = $hoursWorked !== null ? self::formatDecimal($hoursWorked) : null;
        $now = Clock::now()->format('Y-m-d H:i:s');

        $journalId = Database::getInstance()->transaction(function () use (
            $assignmentId,
            $weekNumber,
            $tasksCompleted,
            $formattedHours,
            $learningOutcomes,
            $challenges,
            $nextWeekPlan,
            $now
        ): int {
            $this->assertAssignmentWritableInTx((int) $assignmentId);

            try {
                return $this->journals->insert(
                    (int) $assignmentId,
                    (int) $weekNumber,
                    $tasksCompleted,
                    $formattedHours,
                    $learningOutcomes,
                    $challenges,
                    $nextWeekPlan,
                    $now
                );
            } catch (PDOException $e) {
                if (!Database::isDuplicate($e)) {
                    throw $e;
                }
                throw new HttpException(
                    409,
                    "Nhật ký tuần {$weekNumber} đã tồn tại cho phân công này.",
                    ['week_number' => 'DUPLICATE']
                );
            }
        });

        $created = $this->journals->find($journalId) ?? throw self::notFound();

        return $this->hydrateJournal($created, $ctx);
    }

    /**
     * Updates a DRAFT or NEEDS_REVISION journal owned by the student (FR-16, BR-07, BR-23).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function update(User $user, int $journalId, array $input): array
    {
        Policy::authorize($user->role === User::STUDENT);

        $v = new Validator($input);
        $tasksCompleted = $v->text('tasks_completed', self::MAX_TEXT, required: false);
        $hoursWorked = $v->decimal('hours_worked', 0, 168, required: false);
        $learningOutcomes = $v->text('learning_outcomes', self::MAX_TEXT, required: false);
        $challenges = $v->text('challenges', self::MAX_TEXT, required: false);
        $nextWeekPlan = $v->text('next_week_plan', self::MAX_TEXT, required: false);
        $v->finish();

        $formattedHours = $hoursWorked !== null ? self::formatDecimal($hoursWorked) : null;
        $now = Clock::now()->format('Y-m-d H:i:s');
        $ctx = null;

        Database::getInstance()->transaction(function () use (
            $user,
            $journalId,
            $tasksCompleted,
            $formattedHours,
            $learningOutcomes,
            $challenges,
            $nextWeekPlan,
            $now,
            &$ctx
        ): void {
            $old = $this->journals->lock($journalId) ?? throw self::notFound();
            $assignmentId = (int) $old['assignment_id'];
            $assignment = $this->assignments->findForUser($user, $assignmentId);
            Policy::authorize((int) $assignment['student_id'] === $user->id);

            $this->assertEditableStatus((string) $old['status']);
            $this->assertAssignmentWritableInTx($assignmentId);

            $ctx = $this->journals->findAssignmentContext($assignmentId)
                ?? throw new NotFoundException('Không tìm thấy phân công thực tập.');

            // BR-23: a draft past final deadline can no longer be worked on; NEEDS_REVISION is exempt.
            $isFirstSubmissionPending = $old['status'] === 'DRAFT' && $old['first_submitted_at'] === null;
            $this->assertWeekWindow((int) $old['week_number'], $ctx, requireWithinFinalDeadline: $isFirstSubmissionPending);

            $this->journals->updateContent(
                $journalId,
                $tasksCompleted,
                $formattedHours,
                $learningOutcomes,
                $challenges,
                $nextWeekPlan,
                $now
            );
        });

        $updated = $this->journals->find($journalId) ?? throw self::notFound();

        return $this->hydrateJournal($updated, $ctx);
    }

    /**
     * Deletes a DRAFT journal owned by the student (spec 9.2, BR-07).
     * Submitted, approved, and revision-requested journals cannot be deleted.
     */
    public function deleteDraft(User $user, int $journalId): void
    {
        Policy::authorize($user->role === User::STUDENT);

        Database::getInstance()->transaction(function () use ($user, $journalId): void {
            $old = $this->journals->lock($journalId) ?? throw self::notFound();
            $assignmentId = (int) $old['assignment_id'];
            $assignment = $this->assignments->findForUser($user, $assignmentId);
            Policy::authorize((int) $assignment['student_id'] === $user->id);

            if ($old['status'] !== 'DRAFT') {
                throw new HttpException(
                    409,
                    'Chỉ có thể xóa nhật ký đang ở trạng thái bản nháp.',
                    ['status' => (string) $old['status']]
                );
            }
            $this->assertAssignmentWritableInTx($assignmentId);

            $this->journals->delete($journalId);
        });
    }

    /**
     * Submits a DRAFT or resubmits a NEEDS_REVISION journal (FR-16, BR-07, BR-23).
     * Preserves first_submitted_at on resubmission so late status stays accurate.
     *
     * @param array<string, mixed> $input optional content overrides sent directly from the submit button
     * @return array<string, mixed>
     */
    public function submit(User $user, int $journalId, array $input = []): array
    {
        Policy::authorize($user->role === User::STUDENT);
        $now = Clock::now()->format('Y-m-d H:i:s');
        $ctx = null;

        Database::getInstance()->transaction(function () use ($user, $journalId, $input, $now, &$ctx): void {
            $old = $this->journals->lock($journalId) ?? throw self::notFound();
            $assignmentId = (int) $old['assignment_id'];
            $assignment = $this->assignments->findForUser($user, $assignmentId);
            Policy::authorize((int) $assignment['student_id'] === $user->id);

            $this->assertEditableStatus((string) $old['status']);
            $this->assertAssignmentWritableInTx($assignmentId);

            $ctx = $this->journals->findAssignmentContext($assignmentId)
                ?? throw new NotFoundException('Không tìm thấy phân công thực tập.');

            // BR-23: first submission must be on or before final_date; resubmission after NEEDS_REVISION is exempt.
            $isFirstSubmission = $old['first_submitted_at'] === null;
            $this->assertWeekWindow((int) $old['week_number'], $ctx, requireWithinFinalDeadline: $isFirstSubmission);

            $merged = [
                'tasks_completed' => array_key_exists('tasks_completed', $input)
                    ? $input['tasks_completed']
                    : ($old['tasks_completed'] ?? ''),
                'hours_worked' => array_key_exists('hours_worked', $input)
                    ? $input['hours_worked']
                    : ($old['hours_worked'] ?? ''),
                'learning_outcomes' => array_key_exists('learning_outcomes', $input)
                    ? $input['learning_outcomes']
                    : ($old['learning_outcomes'] ?? ''),
                'challenges' => array_key_exists('challenges', $input)
                    ? $input['challenges']
                    : ($old['challenges'] ?? ''),
                'next_week_plan' => array_key_exists('next_week_plan', $input)
                    ? $input['next_week_plan']
                    : ($old['next_week_plan'] ?? ''),
            ];

            $v = new Validator($merged);
            $tasksCompleted = $v->text('tasks_completed', self::MAX_TEXT, required: true);
            $hoursWorked = $v->decimal('hours_worked', 0, 168, required: false);
            $learningOutcomes = $v->text('learning_outcomes', self::MAX_TEXT, required: false);
            $challenges = $v->text('challenges', self::MAX_TEXT, required: false);
            $nextWeekPlan = $v->text('next_week_plan', self::MAX_TEXT, required: false);
            $v->finish();

            $firstSubmittedAt = $isFirstSubmission ? $now : (string) $old['first_submitted_at'];
            $formattedHours = $hoursWorked !== null ? self::formatDecimal($hoursWorked) : null;

            $this->journals->markSubmitted(
                $journalId,
                (string) $tasksCompleted,
                $formattedHours,
                $learningOutcomes,
                $challenges,
                $nextWeekPlan,
                $firstSubmittedAt,
                $now
            );
        });

        $submitted = $this->journals->find($journalId) ?? throw self::notFound();

        return $this->hydrateJournal($submitted, $ctx);
    }

    /**
     * Checks BR-07 locking rules inside a transaction: assignment must be ACTIVE and ungraded.
     */
    private function assertAssignmentWritableInTx(int $assignmentId): void
    {
        if ($this->assignments->lockStatus($assignmentId) !== 'ACTIVE') {
            throw new HttpException(
                409,
                'Chỉ thao tác nhật ký cho phân công đang hoạt động.',
                ['assignment_id' => 'NOT_ACTIVE']
            );
        }
        if ($this->grades->exists($assignmentId)) {
            throw new HttpException(
                409,
                'Phân công đã có điểm tổng kết nên toàn bộ nhật ký đã bị khóa.',
                ['assignment_id' => 'GRADED']
            );
        }
    }

    /**
     * Checks BR-07 journal status: only DRAFT and NEEDS_REVISION may be modified or submitted.
     */
    private function assertEditableStatus(string $status): void
    {
        if ($status === 'APPROVED') {
            throw new HttpException(
                409,
                'Nhật ký đã được duyệt nên không thể chỉnh sửa hoặc gửi lại.',
                ['status' => 'APPROVED']
            );
        }
        if ($status === 'SUBMITTED') {
            throw new HttpException(
                409,
                'Nhật ký đã được nộp và đang chờ giảng viên duyệt nên không thể chỉnh sửa.',
                ['status' => 'SUBMITTED']
            );
        }
        if ($status !== 'DRAFT' && $status !== 'NEEDS_REVISION') {
            throw new HttpException(
                409,
                'Trạng thái nhật ký hiện tại không cho phép chỉnh sửa.',
                ['status' => $status]
            );
        }
    }

    /**
     * Enforces BR-23 time rules using JournalCalendar and Clock::now().
     *
     * @param array<string, mixed> $ctx
     */
    private function assertWeekWindow(int $weekNumber, array $ctx, bool $requireWithinFinalDeadline): void
    {
        $schedule = $this->scheduleInfo($ctx);
        $totalWeeks = $schedule['total_weeks'];

        if ($weekNumber < 1 || $weekNumber > $totalWeeks) {
            throw new HttpException(
                422,
                "Số tuần thực tập không hợp lệ (chỉ nhận từ tuần 1 đến tuần {$totalWeeks}).",
                ['week_number' => "Tuần thực tập phải nằm trong khoảng từ 1 đến {$totalWeeks}."]
            );
        }

        $dates = $this->calendar->weekDates($schedule['start'], $schedule['end'], $weekNumber);
        $today = self::today();

        if ($today < $dates['start']) {
            $startText = $dates['start']->format('d/m/Y');
            throw new HttpException(
                409,
                "Tuần {$weekNumber} chưa bắt đầu (bắt đầu từ {$startText}). Không thể viết nhật ký trước.",
                ['week_number' => 'WEEK_NOT_STARTED']
            );
        }

        if ($requireWithinFinalDeadline) {
            $finalDate = $this->calendar->finalDate(
                $schedule['start'],
                $schedule['end'],
                $weekNumber,
                $schedule['grace_days'],
                $schedule['late_days']
            );
            if ($today > $finalDate) {
                $finalText = $finalDate->format('d/m/Y');
                throw new HttpException(
                    409,
                    "Đã quá hạn chót nộp nhật ký tuần {$weekNumber} (hạn chót {$finalText}).",
                    ['week_number' => 'PAST_FINAL_DEADLINE']
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $journal
     * @param array<string, mixed> $ctx
     * @return array<string, mixed>
     */
    private function hydrateJournal(array $journal, array $ctx): array
    {
        $schedule = $this->scheduleInfo($ctx);
        $weekNumber = (int) $journal['week_number'];
        $dates = $this->calendar->weekDates($schedule['start'], $schedule['end'], $weekNumber);
        $due = $this->calendar->dueDate($schedule['start'], $schedule['end'], $weekNumber, $schedule['grace_days']);
        $final = $this->calendar->finalDate(
            $schedule['start'],
            $schedule['end'],
            $weekNumber,
            $schedule['grace_days'],
            $schedule['late_days']
        );

        $isLate = $journal['first_submitted_at'] !== null
            && substr((string) $journal['first_submitted_at'], 0, 10) > $due->format('Y-m-d');
        $feedbackMap = $this->journals->findFeedbackByJournalIds([(int) $journal['journal_id']]);

        $journal['start_date'] = $dates['start']->format('Y-m-d');
        $journal['end_date'] = $dates['end']->format('Y-m-d');
        $journal['due_date'] = $due->format('Y-m-d');
        $journal['final_date'] = $final->format('Y-m-d');
        $journal['is_late'] = $isLate;
        $journal['is_graded'] = $this->grades->exists((int) $journal['assignment_id']);
        $journal['feedback'] = $feedbackMap[(int) $journal['journal_id']] ?? [];

        return $journal;
    }

    /**
     * Attaches week dates and late flag to rows returned by search().
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function attachScheduleMeta(array $row): array
    {
        $schedule = $this->scheduleInfo($row);
        $weekNumber = (int) $row['week_number'];

        if ($weekNumber >= 1 && $weekNumber <= $schedule['total_weeks']) {
            $dates = $this->calendar->weekDates($schedule['start'], $schedule['end'], $weekNumber);
            $due = $this->calendar->dueDate($schedule['start'], $schedule['end'], $weekNumber, $schedule['grace_days']);
            $final = $this->calendar->finalDate(
                $schedule['start'],
                $schedule['end'],
                $weekNumber,
                $schedule['grace_days'],
                $schedule['late_days']
            );
            $row['start_date'] = $dates['start']->format('Y-m-d');
            $row['end_date'] = $dates['end']->format('Y-m-d');
            $row['due_date'] = $due->format('Y-m-d');
            $row['final_date'] = $final->format('Y-m-d');
            $row['is_late'] = $row['first_submitted_at'] !== null
                && substr((string) $row['first_submitted_at'], 0, 10) > $due->format('Y-m-d');
        } else {
            $row['start_date'] = null;
            $row['end_date'] = null;
            $row['due_date'] = null;
            $row['final_date'] = null;
            $row['is_late'] = false;
        }

        return $row;
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array{
     *     start: DateTimeImmutable,
     *     end: DateTimeImmutable,
     *     total_weeks: int,
     *     grace_days: int,
     *     late_days: int,
     *     closing_date: DateTimeImmutable
     * }
     */
    private function scheduleInfo(array $ctx): array
    {
        $start = self::parseDate((string) $ctx['actual_start_date']);
        $actualEnd = $ctx['actual_end_date'] !== null ? self::parseDate((string) $ctx['actual_end_date']) : null;
        $semesterEnd = self::parseDate((string) $ctx['internship_end_date']);
        $end = $this->calendar->effectiveEndDate($actualEnd, $semesterEnd);
        $graceDays = max(0, (int) $ctx['journal_grace_days']);
        $lateDays = max(0, (int) $ctx['journal_late_days']);

        if ($end < $start) {
            throw new HttpException(
                409,
                'Khoảng thời gian thực tập của phân công không hợp lệ.',
                ['assignment_id' => 'INVALID_DATES']
            );
        }

        return [
            'start' => $start,
            'end' => $end,
            'total_weeks' => $this->calendar->totalWeeks($start, $end),
            'grace_days' => $graceDays,
            'late_days' => $lateDays,
            'closing_date' => $this->calendar->closingDate($end, $graceDays, $lateDays),
        ];
    }

    private static function today(): DateTimeImmutable
    {
        return Clock::now()->setTime(0, 0, 0);
    }

    private static function parseDate(string $ymd): DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, new DateTimeZone(Clock::TIME_ZONE));
        if ($dt === false) {
            return new DateTimeImmutable($ymd, new DateTimeZone(Clock::TIME_ZONE));
        }

        return $dt;
    }

    private static function parseDateTime(string $sqlDateTime): DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $sqlDateTime, new DateTimeZone(Clock::TIME_ZONE));
        if ($dt === false) {
            return new DateTimeImmutable($sqlDateTime, new DateTimeZone(Clock::TIME_ZONE));
        }

        return $dt;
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
        return new NotFoundException('Không tìm thấy nhật ký tuần.');
    }
}
