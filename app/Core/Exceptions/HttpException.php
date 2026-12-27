<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use RuntimeException;
use Throwable;

/** An error the user may see. $message is shown to them, so write it in Vietnamese. */
class HttpException extends RuntimeException
{
    /** @param array<string, string> $errors field name => error, as in spec 8.4 */
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
