<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

final class ApplicationService
{
    /**
     * Creates an application that is already APPROVED, for approving a company proposal
     * (BR-15). Returns the new application_id.
     *
     * Runs every check of a normal application (BR-01, BR-03, BR-04, BR-13). Only the
     * registration period (BR-02) is checked against $proposedAt instead of now.
     * A refusal is an HttpException whose message gives the reason.
     *
     * Call it inside Database::transaction(), after the position and its programs are
     * saved, and before company_proposals is locked (spec 5.4).
     *
     * STUB until M2-07: checks nothing, saves nothing and returns 1.
     *
     * @param int $approvedBy user_id of the Admin; the student counts as the submitter
     * @param DateTimeImmutable $proposedAt company_proposals.submitted_at
     */
    public function createApproved(
        int $studentId,
        int $positionId,
        int $approvedBy,
        DateTimeImmutable $proposedAt,
    ): int {
        return 1;
    }
}
