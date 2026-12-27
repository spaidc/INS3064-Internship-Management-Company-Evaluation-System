<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

/** The record exists, but this user has no right to it (403). */
final class ForbiddenException extends HttpException
{
    public function __construct(string $message = 'Bạn không có quyền thực hiện thao tác này.')
    {
        parent::__construct(403, $message);
    }
}
