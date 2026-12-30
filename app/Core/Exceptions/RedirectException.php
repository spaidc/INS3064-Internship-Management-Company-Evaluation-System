<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

/** The user must go to another page first. The API answers with the status, a page redirects to $path. */
final class RedirectException extends HttpException
{
    /** @param array<string, string> $errors */
    public function __construct(
        int $status,
        string $message,
        public readonly string $path,
        array $errors = [],
    ) {
        parent::__construct($status, $message, $errors);
    }
}
