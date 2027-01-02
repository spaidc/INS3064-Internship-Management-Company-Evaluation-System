<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Clock;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Validator;
use App\Models\User;
use App\Repositories\CompanyRepository;
use App\Repositories\UserRepository;
use PDOException;

/** Accounts (FR-27, BR-20), and temporary passwords (plan section 9, gap 1). */
final class UserService
{
    private const ROLES = [User::ADMIN, User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR];
    public const STATUSES = ['ACTIVE', 'LOCKED'];
    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    /** Without 0 O 1 l I, because people copy a temporary password by hand. */
    private const PASSWORD_CHARACTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    private const PASSWORD_LENGTH = 12;

    private readonly UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    /**
     * @param array<string, string> $query q, role, status, company_id, page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(array $query): array
    {
        $v = new Validator($query);
        $q = $v->text('q', 200, required: false);
        $role = $v->oneOf('role', self::ROLES, required: false);
        $status = $v->oneOf('status', self::STATUSES, required: false);
        $companyId = $v->id('company_id', required: false);
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        return $this->users->search($q, $role, $status, $companyId, $page, $perPage)
            + ['page' => $page, 'per_page' => $perPage];
    }

    /** @return array<string, mixed> */
    public function get(int $id): array
    {
        return $this->users->details($id) ?? throw self::notFound();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> the account, with "temporary_password" this one time
     */
    public function create(array $input): array
    {
        $v = new Validator($input);
        $data = self::validate($v);
        if ($data['role'] === User::STUDENT) {
            $v->error('role', 'Tài khoản sinh viên được tạo cùng hồ sơ ở trang Sinh viên.');
        }
        $v->finish();

        $password = self::temporaryPassword();
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $id = Database::getInstance()->transaction(function () use ($v, $data, $hash): int {
            self::checkCompany($v, $data['company_id']);

            return self::refuseDuplicate(
                fn (): int => $this->users->insert($data, $hash, Clock::now()->format('Y-m-d H:i:s'))
            );
        });

        return $this->get($id) + ['temporary_password' => $password];
    }

    /**
     * @param array<string, mixed> $input every field, not only the changed ones
     * @return array<string, mixed> the account after the change
     */
    public function update(User $admin, int $id, array $input): array
    {
        $this->get($id);
        $v = new Validator($input);
        $data = self::validate($v);
        $v->finish();

        Database::getInstance()->transaction(function () use ($admin, $id, $v, $data): void {
            $old = $this->users->lock($id) ?? throw self::notFound();
            // So at least one Admin can always log in.
            if ($id === $admin->id && ($data['role'] !== $old['role'] || $data['account_status'] !== 'ACTIVE')) {
                throw new HttpException(
                    409,
                    'Bạn không thể khóa hoặc đổi vai trò tài khoản của chính mình.',
                    [$data['role'] !== $old['role'] ? 'role' : 'account_status' => 'OWN_ACCOUNT']
                );
            }
            $this->checkRoleChange($v, $old, $data);
            self::checkCompany($v, $data['company_id']);
            self::refuseDuplicate(fn () => $this->users->update($id, $data));
        });

        return $this->get($id);
    }

    /** Only an account that nothing refers to; otherwise Admin locks it (spec 9.2). */
    public function delete(User $admin, int $id): void
    {
        if ($id === $admin->id) {
            throw new HttpException(409, 'Bạn không thể xóa tài khoản của chính mình.', ['user_id' => 'OWN_ACCOUNT']);
        }
        // The lock stops other tables from getting this account between the check and the delete.
        Database::getInstance()->transaction(function () use ($id): void {
            $this->users->lock($id) ?? throw self::notFound();
            if ($this->users->isUsed($id)) {
                throw new HttpException(
                    409,
                    'Tài khoản đã có dữ liệu trong hệ thống nên không xóa được. Hãy khóa tài khoản.',
                    ['user_id' => 'IN_USE']
                );
            }
            $this->users->delete($id);
        });
    }

    /**
     * For a forgotten password. Sessions opened with the old password end.
     *
     * @return string the temporary password; only its hash is saved, so it cannot be shown again
     */
    public function resetPassword(User $admin, int $id): string
    {
        if ($id === $admin->id) {
            throw new HttpException(
                409,
                'Hãy dùng trang Đổi mật khẩu cho tài khoản của chính mình.',
                ['user_id' => 'OWN_ACCOUNT']
            );
        }
        $this->get($id);
        $password = self::temporaryPassword();
        $this->users->setPassword($id, password_hash($password, PASSWORD_BCRYPT), true);

        return $password;
    }

    /**
     * The fields that every account has, also a student's.
     *
     * @return array<string, ?string>
     */
    public static function personalFields(Validator $v): array
    {
        return [
            'full_name' => $v->text('full_name', 150),
            'email' => $v->email('email'),
            'phone' => $v->text('phone', 30, required: false),
            'account_status' => $v->oneOf('account_status', self::STATUSES),
        ];
    }

    /**
     * Checks the fields only. The caller adds its own errors and then calls finish().
     *
     * @return array<string, mixed>
     */
    private static function validate(Validator $v): array
    {
        $data = [
            'role' => $v->oneOf('role', self::ROLES),
            'company_id' => $v->id('company_id', required: false),
        ] + self::personalFields($v);
        // BR-20: a company for the supervisor, and for nobody else.
        if ($data['role'] === User::COMPANY_SUPERVISOR && $data['company_id'] === null) {
            $v->error('company_id', 'Hãy chọn công ty của người hướng dẫn.');
        } elseif ($data['role'] !== null && $data['role'] !== User::COMPANY_SUPERVISOR && $data['company_id'] !== null) {
            $v->error('company_id', 'Chỉ người hướng dẫn của công ty mới thuộc về một công ty.');
        }

        return $data;
    }

    /**
     * BR-20: old records need the role, and for a supervisor also the company, that they were made with.
     *
     * @param array<string, mixed> $old
     * @param array<string, mixed> $data
     */
    private function checkRoleChange(Validator $v, array $old, array $data): void
    {
        $roleChanged = $data['role'] !== $old['role'];
        if (!$roleChanged && $data['company_id'] === $old['company_id']) {
            return;
        }
        if ($this->users->isUsed($old['user_id'])) {
            throw new HttpException(
                409,
                'Tài khoản đã có dữ liệu trong hệ thống nên không đổi được vai trò hoặc công ty.',
                [$roleChanged ? 'role' : 'company_id' => 'IN_USE']
            );
        }
        if ($data['role'] === User::STUDENT) {
            $v->error('role', 'Tài khoản sinh viên được tạo cùng hồ sơ ở trang Sinh viên.');
            $v->finish();
        }
    }

    /** The lock keeps the company from being deleted before the account is saved. */
    private static function checkCompany(Validator $v, ?int $companyId): void
    {
        if ($companyId !== null && (new CompanyRepository())->lock($companyId) === null) {
            $v->error('company_id', 'Công ty không tồn tại.');
            $v->finish();
        }
    }

    public static function temporaryPassword(): string
    {
        $password = '';
        for ($i = 0; $i < self::PASSWORD_LENGTH; $i++) {
            $password .= self::PASSWORD_CHARACTERS[random_int(0, strlen(self::PASSWORD_CHARACTERS) - 1)];
        }

        return $password;
    }

    /**
     * The UNIQUE key decides, because two people could pass a check with SELECT at the same time.
     *
     * @template T
     * @param callable(): T $save
     * @return T
     */
    public static function refuseDuplicate(
        callable $save,
        string $field = 'email',
        string $message = 'Email đã được dùng cho tài khoản khác.',
    ): mixed {
        try {
            return $save();
        } catch (PDOException $e) {
            if (!Database::isDuplicate($e)) {
                throw $e;
            }
            throw new HttpException(409, $message, [$field => 'DUPLICATE'], $e);
        }
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy tài khoản.');
    }
}
