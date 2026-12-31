<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Repositories\AssignmentRepository;

final class AssignmentService
{
    private readonly AssignmentRepository $assignments;

    public function __construct()
    {
        $this->assignments = new AssignmentRepository();
    }

    /**
     * Changes the assignment from ACTIVE to COMPLETED when its grade is published.
     * Call it inside the publishing transaction: if it refuses, nothing is published.
     *
     * @throws NotFoundException the assignment does not exist (404)
     * @throws HttpException the assignment is not ACTIVE (409)
     */
    public function complete(int $assignmentId): void
    {
        Database::getInstance()->transaction(function () use ($assignmentId): void {
            $status = $this->assignments->lockStatus($assignmentId)
                ?? throw new NotFoundException('Không tìm thấy phân công thực tập.');
            if ($status !== 'ACTIVE') {
                throw new HttpException(
                    409,
                    'Chỉ hoàn thành được phân công đang thực tập.',
                    ['assignment_id' => $status]
                );
            }
            $this->assignments->setCompleted($assignmentId);
        });
    }
}
