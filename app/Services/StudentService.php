<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Clock;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Validator;
use App\Models\User;
use App\Repositories\ProgramRepository;
use App\Repositories\StudentRepository;
use App\Repositories\UserRepository;

/** Students (FR-03): the account and the profile are created, changed and deleted together (BR-20). */
final class StudentService
{
    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;
    /** profile_note is TEXT, 65535 bytes, and one character needs up to 4. */
    private const MAX_NOTE = 2000;

    private readonly StudentRepository $students;
    private readonly UserRepository $users;

    public function __construct()
    {
        $this->students = new StudentRepository();
        $this->users = new UserRepository();
    }

    /**
     * @param array<string, string> $query q, program_id, internship_eligible (1 or 0), status, page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(array $query): array
    {
        $v = new Validator($query);
        $q = $v->text('q', 200, required: false);
        $programId = $v->id('program_id', required: false);
        $eligible = $v->oneOf('internship_eligible', ['0', '1'], required: false);
        $status = $v->oneOf('status', UserService::STATUSES, required: false);
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        return $this->students->search(
            $q,
            $programId,
            $eligible === null ? null : $eligible === '1',
            $status,
            $page,
            $perPage
        ) + ['page' => $page, 'per_page' => $perPage];
    }

    /** @return array<string, mixed> */
    public function get(int $id): array
    {
        return $this->students->find($id) ?? throw self::notFound();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> the student, with "temporary_password" this one time
     */
    public function create(array $input): array
    {
        $v = new Validator($input);
        [$account, $profile] = self::validate($v);

        $password = UserService::temporaryPassword();
        $hash = password_hash($password, PASSWORD_BCRYPT);
        // One transaction: without a profile there is no account either.
        $id = Database::getInstance()->transaction(function () use ($v, $account, $profile, $hash): int {
            self::checkProgram($v, $profile['program_id'], null);
            $id = UserService::refuseDuplicate(
                fn (): int => $this->users->insert($account, $hash, Clock::now()->format('Y-m-d H:i:s'))
            );
            self::refuseDuplicateCode(fn () => $this->students->insert($id, $profile));

            return $id;
        });

        return $this->get($id) + ['temporary_password' => $password];
    }

    /**
     * @param array<string, mixed> $input every field, not only the changed ones
     * @return array<string, mixed> the student after the change
     */
    public function update(int $id, array $input): array
    {
        $this->get($id);
        $v = new Validator($input);
        [$account, $profile] = self::validate($v);

        Database::getInstance()->transaction(function () use ($id, $v, $account, $profile): void {
            $old = $this->students->lock($id) ?? throw self::notFound();
            $this->users->lock($id);
            self::checkProgram($v, $profile['program_id'], $old['program_id']);
            // Nobody can skip BR-13, so the position of an approved application must accept the new program.
            if (
                $profile['program_id'] !== $old['program_id']
                && !$this->students->approvedPositionsAccept($id, $profile['program_id'])
            ) {
                throw new HttpException(
                    409,
                    'Sinh viên đã được duyệt vào vị trí không nhận ngành này nên không đổi được ngành.',
                    ['program_id' => 'IN_USE']
                );
            }
            UserService::refuseDuplicate(fn () => $this->users->update($id, $account));
            self::refuseDuplicateCode(fn () => $this->students->update($id, $profile));
        });

        return $this->get($id);
    }

    /** Only a student without any other data; otherwise Admin locks the account (spec 9.2). */
    public function delete(int $id): void
    {
        Database::getInstance()->transaction(function () use ($id): void {
            $this->students->lock($id) ?? throw self::notFound();
            $this->users->lock($id);
            if ($this->students->isUsed($id)) {
                throw self::inUse();
            }
            $this->students->delete($id);
            // Without its profile, the account is used only if something else refers to it. Then all is undone.
            if ($this->users->isUsed($id)) {
                throw self::inUse();
            }
            $this->users->delete($id);
        });
    }

    /** @return array{array<string, mixed>, array<string, mixed>} the columns of users and of student_profiles */
    private static function validate(Validator $v): array
    {
        $account = ['role' => User::STUDENT, 'company_id' => null] + UserService::personalFields($v);
        $profile = [
            'student_code' => $v->text('student_code', 30),
            'program_id' => $v->id('program_id'),
            'cohort' => $v->text('cohort', 30, required: false),
            'internship_eligible' => $v->bool('internship_eligible'),
            'profile_note' => $v->text('profile_note', self::MAX_NOTE, required: false),
        ];
        $v->finish();

        return [$account, $profile];
    }

    /** A program that is no longer used stays with its old students, but nobody new gets it. */
    private static function checkProgram(Validator $v, int $programId, ?int $oldProgramId): void
    {
        if ($programId === $oldProgramId) {
            return;
        }
        // The lock keeps the program from being deleted before the student is saved.
        $program = (new ProgramRepository())->lock($programId);
        if ($program === null || !$program['is_active']) {
            $v->error('program_id', 'Ngành không tồn tại hoặc đã ngừng sử dụng.');
            $v->finish();
        }
    }

    private static function refuseDuplicateCode(callable $save): void
    {
        UserService::refuseDuplicate($save, 'student_code', 'Mã sinh viên đã được dùng cho sinh viên khác.');
    }

    private static function inUse(): HttpException
    {
        return new HttpException(
            409,
            'Sinh viên đã có dữ liệu trong hệ thống nên không xóa được. Hãy khóa tài khoản.',
            ['student_id' => 'IN_USE']
        );
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy sinh viên.');
    }
}
