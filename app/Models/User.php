<?php

declare(strict_types=1);

namespace App\Models;

/** The logged-in user. It never carries the password hash. */
final class User
{
    public const ADMIN = 'ADMIN';
    public const STUDENT = 'STUDENT';
    public const LECTURER = 'LECTURER';
    public const COMPANY_SUPERVISOR = 'COMPANY_SUPERVISOR';

    public function __construct(
        /** users.user_id; for a student it is also student_profiles.student_id. */
        public readonly int $id,
        public readonly string $role,
        public readonly string $fullName,
        public readonly string $email,
        /** Only a COMPANY_SUPERVISOR has a company (BR-20). */
        public readonly ?int $companyId = null,
        public readonly bool $mustChangePassword = false,
    ) {
    }
}
