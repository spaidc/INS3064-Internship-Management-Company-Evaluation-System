<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Proves that a request comes from our own page: another site can make the browser send
 * a request, but it cannot read this token.
 *
 * The layout prints it for api.js, which sends it back in the X-CSRF-Token header:
 * <meta name="csrf-token" content="<?= View::e(Csrf::token()) ?>">
 */
final class Csrf
{
    private const KEY = 'csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::KEY, $token);
        }

        return $token;
    }

    public static function isValid(string $token): bool
    {
        $expected = Session::get(self::KEY);

        return is_string($expected) && hash_equals($expected, $token);
    }
}
