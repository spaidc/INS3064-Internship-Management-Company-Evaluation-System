<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised by M2 when an approval fills a position's capacity or a company's semester quota (BR-03).
 * Notifies all students still PENDING on that position or company.
 */
final class PositionFilled
{
    public const SCOPE_POSITION = 'POSITION';
    public const SCOPE_COMPANY = 'COMPANY';

    public function __construct(
        public string $scope,
        public int $positionId,
        public int $companyId,
        public int $semesterId,
    ) {
    }
}
