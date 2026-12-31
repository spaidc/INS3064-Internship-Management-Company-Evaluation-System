<?php

declare(strict_types=1);

namespace App\Services;

final class EvaluationService
{
    /**
     * Called by M2 inside the assignment-update transaction when the lecturer or
     * company supervisor changes (BR-08). Removes the previous evaluator's DRAFT
     * evaluation if one exists, while preserving any SUBMITTED evaluation.
     *
     * STUB until M4-08: changes nothing.
     *
     * @param 'company'|'lecturer' $side
     */
    public function evaluatorChanged(int $assignmentId, string $side): void
    {
    }
}
