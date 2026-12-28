<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    /**
     * The logged-in user, or null.
     *
     * STUB until M1-04: always a fake Admin.
     */
    public static function user(): ?User
    {
        return new User(id: 1, role: User::ADMIN, fullName: 'Admin (stub)', email: 'admin@example.com');
    }
}
