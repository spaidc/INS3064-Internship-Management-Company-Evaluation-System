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
use App\Repositories\PositionRepository;

/** Internship positions and the programs they accept (FR-06, FR-07, BR-13). */
final class PositionService
{
    public const WORK_MODES = ['ONSITE', 'REMOTE', 'HYBRID'];
    public const STATUSES = ['DRAFT', 'OPEN', 'CLOSED'];

    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    private readonly PositionRepository $positions;

    public function __construct()
    {
        $this->positions = new PositionRepository();
    }

    /**
     * Admin sees every position; a student only sees open ones in an active semester.
     *
     * @param array<string, string> $query q, program_id, company_id, semester_id, status, work_mode,
     *     available (1: a free place and the deadline has not passed), page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(User $user, array $query): array
    {
        $v = new Validator($query);
        $filters = [
            'q' => $v->text('q', 200, required: false),
            'program_id' => $v->id('program_id', required: false),
            'company_id' => $v->id('company_id', required: false),
            'semester_id' => $v->id('semester_id', required: false),
            'status' => $v->oneOf('status', self::STATUSES, required: false),
            'work_mode' => $v->oneOf('work_mode', self::WORK_MODES, required: false),
        ];
        $available = $v->oneOf('available', ['0', '1'], required: false) === '1';
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        if ($user->role !== User::ADMIN) {
            $filters['status'] = 'OPEN';
            $filters['semester_status'] = 'ACTIVE';
        }
        $now = $available ? Clock::now()->format('Y-m-d H:i:s') : null;

        return $this->positions->search($filters, $now, $page, $perPage) + ['page' => $page, 'per_page' => $perPage];
    }

    /**
     * A student may still open a CLOSED position, because an old application can point to it.
     *
     * @return array<string, mixed>
     */
    public function get(User $user, int $id): array
    {
        $position = $this->positions->find($id) ?? throw self::notFound();
        Policy::authorize($user->role === User::ADMIN || $position['status'] !== 'DRAFT');

        return $position;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> the new position
     */
    public function create(array $input): array
    {
        [$data, $programIds] = $this->validate($input);

        $id = Database::getInstance()->transaction(function () use ($data, $programIds): int {
            $this->checkReferences($data, $programIds, null, []);
            $id = $this->positions->insert($data, Clock::now()->format('Y-m-d H:i:s'));
            $this->positions->savePrograms($id, $programIds);

            return $id;
        });

        return $this->positions->find($id) ?? throw self::notFound();
    }

    /**
     * @param array<string, mixed> $input every field, not only the changed ones
     * @return array<string, mixed> the position after the change
     */
    public function update(int $id, array $input): array
    {
        [$data, $programIds] = $this->validate($input);

        Database::getInstance()->transaction(function () use ($id, $data, $programIds): void {
            $old = $this->positions->lock($id) ?? throw self::notFound();
            $applications = $this->positions->lockApplications($id);
            $this->checkReferences($data, $programIds, $old, $this->positions->programIds($id));
            $this->checkApplications($id, $data, $programIds, $old, $applications);
            $this->positions->update($id, $data);
            $this->positions->savePrograms($id, $programIds);
        });

        return $this->positions->find($id) ?? throw self::notFound();
    }

    /** Only a position that nothing refers to; otherwise Admin closes it (spec 9.2). */
    public function delete(int $id): void
    {
        Database::getInstance()->transaction(function () use ($id): void {
            $this->positions->lock($id) ?? throw self::notFound();
            if ($this->positions->lockApplications($id) !== [] || $this->positions->isFromProposal($id)) {
                throw new HttpException(
                    409,
                    'Vị trí đã có đơn đăng ký hoặc được tạo từ đề xuất nên không xóa được. Hãy chuyển sang trạng thái đóng.',
                    ['position_id' => 'IN_USE']
                );
            }
            $this->positions->delete($id);
        });
    }

    /**
     * @param array<string, mixed> $input
     * @return array{array<string, int|string|null>, list<int>} columns and program IDs
     */
    private function validate(array $input): array
    {
        $v = new Validator($input);
        $data = [
            'company_id' => $v->id('company_id'),
            'semester_id' => $v->id('semester_id'),
            'title' => $v->text('title', 200),
            'description' => $v->text('description', 5000, required: false),
            'requirements' => $v->text('requirements', 5000, required: false),
            'work_location' => $v->text('work_location', 255, required: false),
            'work_mode' => $v->oneOf('work_mode', self::WORK_MODES),
            'capacity' => $v->int('capacity', 1, 1000),
            'application_deadline' => $v->dateTime('application_deadline'),
            'status' => $v->oneOf('status', self::STATUSES),
        ];
        $programIds = $v->ids('program_ids', required: false);
        if ($data['status'] === 'OPEN' && $programIds === []) {
            $v->error('program_ids', 'Phải chọn ít nhất một ngành trước khi mở vị trí.');
        }
        $v->finish();

        return [$data, $programIds ?? []];
    }

    /**
     * The company, semester and programs exist and may be used. What the position already
     * had is not checked again, so an old position can still be corrected or closed.
     *
     * @param array<string, int|string|null> $data
     * @param list<int> $programIds
     * @param array<string, mixed>|null $old null for a new position
     * @param list<int> $oldProgramIds
     */
    private function checkReferences(array $data, array $programIds, ?array $old, array $oldProgramIds): void
    {
        $company = $this->positions->companyStatus($data['company_id']);
        $semester = $this->positions->semesterStatus($data['semester_id']);
        $added = array_values(array_diff($programIds, $oldProgramIds));

        $v = new Validator([]);
        if ($company === null) {
            $v->error('company_id', 'Công ty không tồn tại.');
        }
        if ($semester === null) {
            $v->error('semester_id', 'Kỳ thực tập không tồn tại.');
        }
        if (count($this->positions->activePrograms($added)) !== count($added)) {
            $v->error('program_ids', 'Có ngành không tồn tại hoặc đã ngừng sử dụng.');
        }
        $v->finish();

        $opens = $data['status'] === 'OPEN' && ($old === null || $old['status'] !== 'OPEN'
            || $old['company_id'] !== $data['company_id'] || $old['semester_id'] !== $data['semester_id']);
        if ($opens && $company === 'INACTIVE') {
            throw new HttpException(409, 'Công ty đã ngừng hợp tác nên không mở được vị trí.', ['company_id' => 'INACTIVE']);
        }
        if ($opens && $semester === 'CLOSED') {
            throw new HttpException(409, 'Kỳ thực tập đã đóng nên không mở được vị trí.', ['semester_id' => 'CLOSED']);
        }
    }

    /**
     * A change must not break applications that already exist.
     *
     * @param array<string, int|string|null> $data
     * @param list<int> $programIds
     * @param array<string, mixed> $old
     * @param list<array{status: string, program_id: int}> $applications
     */
    private function checkApplications(int $id, array $data, array $programIds, array $old, array $applications): void
    {
        $moved = $old['company_id'] !== $data['company_id'] || $old['semester_id'] !== $data['semester_id'];
        if ($moved && ($applications !== [] || $this->positions->isFromProposal($id))) {
            throw new HttpException(
                409,
                'Vị trí đã có đơn đăng ký hoặc được tạo từ đề xuất nên không đổi được công ty và kỳ.',
                [$old['company_id'] !== $data['company_id'] ? 'company_id' : 'semester_id' => 'IN_USE']
            );
        }

        $approved = array_filter($applications, fn (array $row): bool => $row['status'] === 'APPROVED');
        if ($data['capacity'] < count($approved)) {
            throw new HttpException(
                409,
                'Chỉ tiêu không được thấp hơn số đơn đã duyệt (' . count($approved) . ').',
                ['capacity' => 'BELOW_APPROVED']
            );
        }
        // Nobody can skip BR-13, so an approved student's program has to stay.
        if (array_diff(array_column($approved, 'program_id'), $programIds) !== []) {
            throw new HttpException(
                409,
                'Không bỏ được ngành của sinh viên đã được duyệt vào vị trí này.',
                ['program_ids' => 'IN_USE']
            );
        }
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy vị trí thực tập.');
    }
}
