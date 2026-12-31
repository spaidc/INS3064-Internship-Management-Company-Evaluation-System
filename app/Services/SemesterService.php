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
use App\Repositories\SemesterRepository;
use DateTimeImmutable;
use PDOException;

/** Internship semester configuration: dates, weights, and compliance thresholds (FR-04, FR-20, BR-11). */
final class SemesterService
{
    public const STATUSES = ['DRAFT', 'ACTIVE', 'CLOSED'];

    public const DEFAULTS = [
        'journal_grace_days' => 3,
        'journal_late_days' => 7,
        'stale_after_days' => 14,
        'revision_due_days' => 7,
        'risk_missing_journals' => 2,
        'min_journal_rate' => '80.00',
        'evaluation_due_days' => 14,
    ];

    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;
    private const DUPLICATE_KEY = 1062;

    private SemesterRepository $semesters;

    public function __construct(?SemesterRepository $semesters = null)
    {
        $this->semesters = $semesters ?? new SemesterRepository();
    }

    /**
     * Admin sees every semester; other roles only see ACTIVE and CLOSED semesters (BR-12).
     *
     * @param array<string, string> $query q, status, page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(User $user, array $query): array
    {
        $v = new Validator($query);
        $filters = [
            'q' => $v->text('q', 100, required: false),
            'status' => $v->oneOf('status', self::STATUSES, required: false),
        ];
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        if ($user->role !== User::ADMIN) {
            if ($filters['status'] === 'DRAFT') {
                return [
                    'items' => [],
                    'total' => 0,
                    'page' => $page,
                    'per_page' => $perPage,
                ];
            }
            $filters['exclude_draft'] = true;
        }

        $result = $this->semesters->search($filters, $page, $perPage);
        $now = Clock::now();
        $items = array_map(
            static fn (array $row): array => self::enrich($row, $now),
            $result['items']
        );

        return [
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /** @return array<string, mixed> */
    public function get(User $user, int $id): array
    {
        $semester = $this->semesters->find($id) ?? throw self::notFound();
        Policy::authorize($user->role === User::ADMIN || $semester['status'] !== 'DRAFT');

        return self::enrich($semester, Clock::now());
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> the created semester
     */
    public function create(array $input): array
    {
        $data = $this->validate($input, true);

        $id = Database::getInstance()->transaction(function () use ($data): int {
            try {
                return $this->semesters->insert($data);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) !== self::DUPLICATE_KEY) {
                    throw $e;
                }
                throw new HttpException(
                    409,
                    'Tên kỳ thực tập đã tồn tại.',
                    ['semester_name' => 'DUPLICATE']
                );
            }
        });

        $created = $this->semesters->find($id) ?? throw self::notFound();

        return self::enrich($created, Clock::now());
    }

    /**
     * @param array<string, mixed> $input full semester payload
     * @return array<string, mixed> the updated semester
     */
    public function update(int $id, array $input): array
    {
        $data = $this->validate($input, false);

        Database::getInstance()->transaction(function () use ($id, $data): void {
            $old = $this->semesters->lock($id) ?? throw self::notFound();
            self::checkStatusTransition((string) $old['status'], (string) $data['status']);

            if ($old['status'] !== 'CLOSED' && $data['status'] === 'CLOSED') {
                $active = $this->semesters->activeAssignments($id);
                if ($active !== []) {
                    $summary = implode('; ', array_map(
                        static fn (array $row): string => sprintf(
                            '#%d %s (%s - %s)',
                            (int) $row['assignment_id'],
                            (string) $row['student_name'],
                            (string) $row['student_code'],
                            (string) $row['company_name']
                        ),
                        $active
                    ));
                    throw new HttpException(
                        409,
                        'Không thể đóng kỳ thực tập vì vẫn còn ' . count($active)
                        . ' phân công đang thực tập chưa hoàn thành: ' . $summary . '.',
                        ['status' => 'ACTIVE_ASSIGNMENTS']
                    );
                }
            }

            try {
                $this->semesters->update($id, $data);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) !== self::DUPLICATE_KEY) {
                    throw $e;
                }
                throw new HttpException(
                    409,
                    'Tên kỳ thực tập đã tồn tại.',
                    ['semester_name' => 'DUPLICATE']
                );
            }
        });

        $updated = $this->semesters->find($id) ?? throw self::notFound();

        return self::enrich($updated, Clock::now());
    }

    /**
     * Lists unfinished (ACTIVE) assignments blocking a semester from closing (section 9, gap 4).
     *
     * @return array{semester_id: int, count: int, items: list<array<string, mixed>>}
     */
    public function activeAssignments(int $id): array
    {
        $this->semesters->find($id) ?? throw self::notFound();
        $items = $this->semesters->activeAssignments($id);

        return [
            'semester_id' => $id,
            'count' => count($items),
            'items' => $items,
        ];
    }

    /** Deletes an unused DRAFT/ACTIVE semester; CLOSED or referenced semesters return 409. */
    public function delete(int $id): void
    {
        Database::getInstance()->transaction(function () use ($id): void {
            $old = $this->semesters->lock($id) ?? throw self::notFound();
            if ($old['status'] === 'CLOSED') {
                throw new HttpException(
                    409,
                    'Kỳ thực tập đã đóng không được xóa để bảo toàn hồ sơ học vụ.',
                    ['status' => 'CLOSED']
                );
            }
            if ($this->semesters->hasReferences($id)) {
                throw new HttpException(
                    409,
                    'Kỳ thực tập đã có vị trí, đề xuất hoặc chỉ tiêu công ty nên không xóa được. Hãy đóng kỳ thay vì xóa.',
                    ['semester_id' => 'IN_USE']
                );
            }
            $this->semesters->delete($id);
        });
    }

    /**
     * Validates all semester fields, dates, BR-11 weight total, and compliance limits.
     *
     * @param array<string, mixed> $input
     * @return array<string, int|string>
     */
    public function validate(array $input, bool $isCreate): array
    {
        $v = new Validator($input);
        $data = [
            'semester_name' => $v->text('semester_name', 100),
            'registration_open_at' => $v->dateTime('registration_open_at'),
            'registration_close_at' => $v->dateTime('registration_close_at'),
            'internship_start_date' => $v->date('internship_start_date'),
            'internship_end_date' => $v->date('internship_end_date'),
            'company_weight' => $v->decimal('company_weight', 0, 100),
            'lecturer_weight' => $v->decimal('lecturer_weight', 0, 100),
            'passing_score' => $v->decimal('passing_score', 0, 100),
            'journal_grace_days' => $v->int('journal_grace_days', 0, 60, required: false) ?? self::DEFAULTS['journal_grace_days'],
            'journal_late_days' => $v->int('journal_late_days', 0, 60, required: false) ?? self::DEFAULTS['journal_late_days'],
            'stale_after_days' => $v->int('stale_after_days', 1, 180, required: false) ?? self::DEFAULTS['stale_after_days'],
            'revision_due_days' => $v->int('revision_due_days', 1, 60, required: false) ?? self::DEFAULTS['revision_due_days'],
            'risk_missing_journals' => $v->int('risk_missing_journals', 1, 52, required: false) ?? self::DEFAULTS['risk_missing_journals'],
            'min_journal_rate' => $v->decimal('min_journal_rate', 0, 100, required: false) ?? self::DEFAULTS['min_journal_rate'],
            'evaluation_due_days' => $v->int('evaluation_due_days', 1, 90, required: false) ?? self::DEFAULTS['evaluation_due_days'],
            'status' => $isCreate
                ? ($v->oneOf('status', self::STATUSES, required: false) ?? 'DRAFT')
                : $v->oneOf('status', self::STATUSES),
        ];

        if ($isCreate && $data['status'] === 'CLOSED') {
            $v->error('status', 'Kỳ thực tập mới tạo không thể ở trạng thái đã đóng.');
        }

        if (
            $data['registration_open_at'] !== null
            && $data['registration_close_at'] !== null
            && $data['registration_open_at'] >= $data['registration_close_at']
        ) {
            $v->error('registration_close_at', 'Thời điểm đóng đăng ký phải sau thời điểm mở đăng ký.');
        }

        if (
            $data['internship_start_date'] !== null
            && $data['internship_end_date'] !== null
            && $data['internship_start_date'] >= $data['internship_end_date']
        ) {
            $v->error('internship_end_date', 'Ngày kết thúc thực tập phải sau ngày bắt đầu thực tập.');
        }

        if ($data['company_weight'] !== null && $data['lecturer_weight'] !== null) {
            if (self::toHundredths($data['company_weight']) + self::toHundredths($data['lecturer_weight']) !== 10000) {
                $v->error('lecturer_weight', 'Tổng trọng số doanh nghiệp và giảng viên phải bằng 100%.');
            }
        }

        $v->finish();

        $data['company_weight'] = self::formatDecimal((string) $data['company_weight']);
        $data['lecturer_weight'] = self::formatDecimal((string) $data['lecturer_weight']);
        $data['passing_score'] = self::formatDecimal((string) $data['passing_score']);
        $data['min_journal_rate'] = self::formatDecimal((string) $data['min_journal_rate']);

        return $data;
    }

    /**
     * Derives the current lifecycle phase from status and dates (spec 5.3).
     *
     * @param array<string, mixed> $semester
     */
    public static function computePhase(array $semester, DateTimeImmutable $now): string
    {
        $status = (string) ($semester['status'] ?? 'DRAFT');
        if ($status === 'DRAFT') {
            return 'DRAFT';
        }
        if ($status === 'CLOSED') {
            return 'CLOSED';
        }

        $today = $now->format('Y-m-d');
        $nowStr = $now->format('Y-m-d H:i:s');

        if ($today > (string) $semester['internship_end_date']) {
            return 'ENDED';
        }
        if ($today >= (string) $semester['internship_start_date']) {
            return 'IN_PROGRESS';
        }
        if ($nowStr >= (string) $semester['registration_open_at'] && $nowStr <= (string) $semester['registration_close_at']) {
            return 'REGISTRATION_OPEN';
        }
        if ($nowStr < (string) $semester['registration_open_at']) {
            return 'BEFORE_REGISTRATION';
        }

        return 'BEFORE_INTERNSHIP';
    }

    private static function checkStatusTransition(string $from, string $to): void
    {
        if ($from === $to) {
            return;
        }
        if ($from === 'CLOSED') {
            throw new HttpException(
                409,
                'Kỳ thực tập đã đóng không thể mở lại.',
                ['status' => 'INVALID_TRANSITION']
            );
        }
        if ($from === 'ACTIVE' && $to === 'DRAFT') {
            throw new HttpException(
                409,
                'Kỳ đang hoạt động không thể chuyển về bản nháp.',
                ['status' => 'INVALID_TRANSITION']
            );
        }
        if ($from === 'DRAFT' && $to === 'CLOSED') {
            throw new HttpException(
                409,
                'Chỉ đóng được kỳ thực tập đang hoạt động.',
                ['status' => 'INVALID_TRANSITION']
            );
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function enrich(array $row, DateTimeImmutable $now): array
    {
        $row['phase'] = self::computePhase($row, $now);

        return $row;
    }

    /** Converts a non-negative decimal string (up to 2 decimals) into exact integer hundredths. */
    private static function toHundredths(string $value): int
    {
        $parts = explode('.', $value, 2);
        $whole = (int) $parts[0];
        $frac = str_pad($parts[1] ?? '', 2, '0');

        return ($whole * 100) + (int) substr($frac, 0, 2);
    }

    private static function formatDecimal(string $value): string
    {
        $hundredths = self::toHundredths($value);

        return sprintf('%d.%02d', intdiv($hundredths, 100), $hundredths % 100);
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy kỳ thực tập.');
    }
}
