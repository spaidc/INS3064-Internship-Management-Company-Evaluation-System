<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Validator;
use App\Models\User;
use App\Repositories\ProgramRepository;
use PDOException;

/** Academic programs (FR-28). A service checks the input and the rules; it knows no SQL and no HTML. */
final class ProgramService
{
    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    private readonly ProgramRepository $programs;

    public function __construct()
    {
        $this->programs = new ProgramRepository();
    }

    /**
     * Admin sees every program. The others only choose from this list, so they get the active ones.
     *
     * @param array<string, string> $query q, is_active (1 or 0), page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(User $user, array $query): array
    {
        $v = new Validator($query);
        $q = $v->text('q', 200, required: false);
        $isActive = $v->oneOf('is_active', ['0', '1'], required: false);
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        if ($user->role !== User::ADMIN) {
            $isActive = '1';
        }

        return $this->programs->search($q, $isActive === null ? null : $isActive === '1', $page, $perPage)
            + ['page' => $page, 'per_page' => $perPage];
    }

    /**
     * Everyone may open one program, even an old one, because a student or position can still have it.
     *
     * @return array<string, mixed>
     */
    public function get(int $id): array
    {
        return $this->programs->find($id) ?? throw self::notFound();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> the new program
     */
    public function create(array $input): array
    {
        $data = self::validate($input);
        $id = self::refuseDuplicate(fn (): int => $this->programs->insert($data));

        return $this->get($id);
    }

    /**
     * @param array<string, mixed> $input every field, not only the changed ones
     * @return array<string, mixed> the program after the change
     */
    public function update(int $id, array $input): array
    {
        $this->get($id);
        $data = self::validate($input);
        self::refuseDuplicate(fn () => $this->programs->update($id, $data));

        return $this->get($id);
    }

    /** Only a program that nobody uses; otherwise Admin deactivates it (spec 9.2). */
    public function delete(int $id): void
    {
        // The lock stops a student or position from getting the program between the check and the delete.
        Database::getInstance()->transaction(function () use ($id): void {
            $this->programs->lock($id) ?? throw self::notFound();
            if ($this->programs->isUsed($id)) {
                throw new HttpException(
                    409,
                    'Ngành đã có sinh viên hoặc vị trí thực tập nên không xóa được. Hãy chuyển sang ngừng sử dụng.',
                    ['program_id' => 'IN_USE']
                );
            }
            $this->programs->delete($id);
        });
    }

    /**
     * @param array<string, mixed> $input
     * @return array{program_code: string, program_name: string, department_name: ?string, is_active: bool}
     */
    private static function validate(array $input): array
    {
        $v = new Validator($input);
        $data = [
            'program_code' => $v->text('program_code', 30),
            'program_name' => $v->text('program_name', 200),
            'department_name' => $v->text('department_name', 200, required: false),
            'is_active' => $v->bool('is_active'),
        ];
        $v->finish();

        return $data;
    }

    /**
     * The UNIQUE key decides, because two people could pass a check with SELECT at the same time.
     *
     * @template T
     * @param callable(): T $save
     * @return T
     */
    private static function refuseDuplicate(callable $save): mixed
    {
        try {
            return $save();
        } catch (PDOException $e) {
            if (!Database::isDuplicate($e)) {
                throw $e;
            }
            throw new HttpException(409, 'Mã ngành đã tồn tại.', ['program_code' => 'DUPLICATE'], $e);
        }
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy ngành học.');
    }
}
