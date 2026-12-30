<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised by M1 when Admin reviews a student's company proposal (APPROVED, NEEDS_INFO or REJECTED).
 * Notifies the student.
 */
final class ProposalReviewed
{
    public const DECISION_APPROVED = 'APPROVED';
    public const DECISION_NEEDS_INFO = 'NEEDS_INFO';
    public const DECISION_REJECTED = 'REJECTED';

    public function __construct(
        public int $proposalId,
        public int $studentId,
        /** One of APPROVED, NEEDS_INFO, REJECTED (spec 5.3). */
        public string $decision,
        public ?string $reviewNote = null,
    ) {
    }
}
