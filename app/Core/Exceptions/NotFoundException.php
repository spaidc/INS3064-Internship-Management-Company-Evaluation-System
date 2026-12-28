<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

/** The record does not exist (404). */
final class NotFoundException extends HttpException
{
    public function __construct(string $message = 'Không tìm thấy dữ liệu.')
    {
        parent::__construct(404, $message);
    }
}
