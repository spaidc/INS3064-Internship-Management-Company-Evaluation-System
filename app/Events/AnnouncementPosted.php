<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised by M3 when Admin posts an announcement to a chosen role or everyone (FR-19).
 * Notifies all ACTIVE users in $targetRole (or all ACTIVE users when TARGET_ALL).
 */
final class AnnouncementPosted
{
    public const TARGET_ALL = 'ALL';

    public function __construct(
        public string $title,
        public string $message,
        /** One of ADMIN, STUDENT, LECTURER, COMPANY_SUPERVISOR, or ALL. */
        public string $targetRole,
        public int $authorId,
    ) {
    }
}
