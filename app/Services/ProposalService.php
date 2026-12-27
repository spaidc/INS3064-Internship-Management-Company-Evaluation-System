<?php

declare(strict_types=1);

namespace App\Services;

final class ProposalService
{
    /**
     * Withdraws the student's open proposal (PENDING or NEEDS_INFO) in this semester,
     * because another application was approved (BR-25). Returns true if there was one.
     *
     * Call it inside the approval transaction, as the last step: student_profiles must
     * already be locked, and company_proposals is locked last (spec 5.4).
     *
     * STUB until M1-09: changes nothing and returns false.
     */
    public function withdrawOpen(int $studentId, int $semesterId): bool
    {
        return false;
    }
}
