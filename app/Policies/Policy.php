<?php

declare(strict_types=1);

namespace App\Policies;

use App\Core\Exceptions\ForbiddenException;

/**
 * The third layer of BR-12: after login and role, does this record belong to the user?
 */
final class Policy
{
    /**
     * Stops the request with 403 unless $allowed is true. Example:
     * Policy::authorize($proposal['student_id'] === $user->id);
     */
    public static function authorize(bool $allowed, ?string $message = null): void
    {
        if (!$allowed) {
            throw $message === null ? new ForbiddenException() : new ForbiddenException($message);
        }
    }
}
