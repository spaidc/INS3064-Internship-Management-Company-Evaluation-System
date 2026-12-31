<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;
use App\Repositories\UserRepository;

/** Who is logged in. The session holds only the ID; the account itself is read again on every request. */
final class Auth
{
    private const KEY = 'auth';

    private static ?User $user = null;

    private static bool $loaded = false;

    private static ?User $actingAs = null;

    /** The logged-in user, or null. Never null in a controller, unless its route is PUBLIC. */
    public static function user(): ?User
    {
        if (self::$actingAs !== null) {
            return self::$actingAs;
        }
        if (!self::$loaded) {
            self::$user = self::load();
            self::$loaded = true;
        }

        return self::$user;
    }

    /**
     * Starts a new session for this account. AuthService checks the password first.
     *
     * @param array<string, mixed> $account a row from UserRepository
     */
    public static function login(array $account): void
    {
        // A new session ID, so an ID that someone knew before the login is worthless.
        Session::restart();
        Session::set(self::KEY, [
            'user_id' => $account['user_id'],
            'password' => self::fingerprint($account),
            'seen_at' => Clock::now()->getTimestamp(),
        ]);
        self::reset();
    }

    public static function logout(): void
    {
        Session::restart();
        self::reset();
    }

    /** App calls this before each request, so an account that was just locked is noticed. */
    public static function reset(): void
    {
        self::$user = null;
        self::$loaded = false;
    }

    /** For tests only: use this user without a login or a database. Null goes back to the session. */
    public static function actAs(?User $user): void
    {
        self::$actingAs = $user;
        self::reset();
    }

    private static function load(): ?User
    {
        $login = Session::get(self::KEY);
        $now = Clock::now()->getTimestamp();
        // PHP deletes old session files only now and then, so check the time here as well.
        if (!is_array($login) || $now - $login['seen_at'] > Session::LIFETIME) {
            return null;
        }

        $account = (new UserRepository())->find($login['user_id']);
        if (
            $account === null
            || $account['account_status'] !== 'ACTIVE'
            // After a password change, sessions opened with the old password end.
            || !hash_equals($login['password'], self::fingerprint($account))
        ) {
            return null;
        }
        Session::set(self::KEY, ['seen_at' => $now] + $login);

        return new User(
            id: $account['user_id'],
            role: $account['role'],
            fullName: $account['full_name'],
            email: $account['email'],
            companyId: $account['company_id'],
            mustChangePassword: (bool) $account['must_change_password'],
        );
    }

    /** @param array<string, mixed> $account */
    private static function fingerprint(array $account): string
    {
        return hash('sha256', $account['password_hash']);
    }
}
