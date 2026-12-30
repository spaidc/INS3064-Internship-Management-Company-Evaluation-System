<?php

declare(strict_types=1);

namespace App\Core;

/** The only place that touches $_SESSION. The session starts when it is first needed. */
final class Session
{
    /** Log out after two hours without a request, so a long journal can be written in peace. */
    public const LIFETIME = 7200;

    public static function get(string $key): mixed
    {
        self::start();

        return $_SESSION[$key] ?? null;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /** Empties the session and gives it a new ID, for login and logout. */
    public static function restart(): void
    {
        self::start();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    private static function start(): void
    {
        // Tests and scripts in bin/ have no browser, so an array is enough there.
        if (PHP_SAPI === 'cli') {
            $_SESSION ??= [];
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('internship_session');
        session_start([
            'gc_maxlifetime' => self::LIFETIME,
            // Refuse a session id that the server did not create itself.
            'use_strict_mode' => true,
            'cookie_path' => Url::to('/'),
            // JavaScript cannot read the cookie, and other sites cannot send it with a POST.
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
            // Response sets its own cache header.
            'cache_limiter' => '',
        ]);
    }
}
