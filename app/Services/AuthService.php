<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Clock;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\HttpException;
use App\Core\Validator;
use App\Models\User;
use App\Repositories\UserRepository;

/** FR-01 and FR-30. */
final class AuthService
{
    private const MIN_LENGTH = 8;

    /** bcrypt ignores everything after 72 bytes. */
    private const MAX_BYTES = 72;

    /** Hash of a random text. Checking it makes an unknown email take as long as a wrong password. */
    private const NO_ACCOUNT = '$2y$10$usesomesillystringforeRmMkjRXjMTFWPmQHTYxBPyi8U/oZQC6';

    private readonly UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    /** @param array<string, mixed> $input email, password */
    public function login(array $input): User
    {
        $v = new Validator($input);
        $email = $v->text('email', 255);
        $password = $v->password('password');
        $v->finish();

        $account = $this->users->findByEmail($email);
        // The same answer for both mistakes, so nobody can find out which emails have an account.
        // Not 401: api.js answers that by opening the login page again.
        if (!password_verify($password, $account['password_hash'] ?? self::NO_ACCOUNT) || $account === null) {
            throw new HttpException(422, 'Email hoặc mật khẩu không đúng.');
        }
        if ($account['account_status'] !== 'ACTIVE') {
            throw new ForbiddenException('Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
        }

        $this->users->setLastLogin($account['user_id'], Clock::now()->format('Y-m-d H:i:s'));
        Auth::login($account);

        return Auth::user();
    }

    /** @param array<string, mixed> $input current_password, new_password, new_password_confirmation */
    public function changePassword(User $user, array $input): void
    {
        $v = new Validator($input);
        $current = $v->password('current_password');
        $new = $v->password('new_password');
        $confirmation = $v->password('new_password_confirmation');
        if ($new !== null) {
            if (mb_strlen($new) < self::MIN_LENGTH) {
                $v->error('new_password', 'Mật khẩu mới cần ít nhất ' . self::MIN_LENGTH . ' ký tự.');
            } elseif (strlen($new) > self::MAX_BYTES) {
                $v->error('new_password', 'Mật khẩu mới quá dài.');
            } elseif ($new === $current) {
                $v->error('new_password', 'Mật khẩu mới phải khác mật khẩu hiện tại.');
            } elseif ($confirmation !== null && $confirmation !== $new) {
                $v->error('new_password_confirmation', 'Mật khẩu nhập lại không khớp.');
            }
        }
        if ($current !== null && !password_verify($current, $this->users->find($user->id)['password_hash'])) {
            $v->error('current_password', 'Mật khẩu hiện tại không đúng.');
        }
        $v->finish();

        $this->users->setPassword($user->id, password_hash($new, PASSWORD_BCRYPT), false);
        // Other devices are logged out; this one goes on in a new session.
        Auth::login($this->users->find($user->id));
    }
}
