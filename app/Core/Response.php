<?php

declare(strict_types=1);

namespace App\Core;

/**
 * What a controller returns. Every API answer has the same four keys (spec 8.4).
 *
 * M1-03 adds sending it to the browser.
 */
final class Response
{
    /** @param array{success: bool, data: mixed, message: string, errors: object} $payload */
    private function __construct(
        public readonly int $status,
        public readonly array $payload,
    ) {
    }

    /** Use status 201 when something was created. */
    public static function ok(mixed $data = null, string $message = '', int $status = 200): self
    {
        return new self($status, [
            'success' => true,
            'data' => $data,
            'message' => $message,
            'errors' => (object) [],
        ]);
    }

    /** @param array<string, string> $errors field name => error, for example ['position_id' => 'FULL'] */
    public static function error(string $message, int $status, array $errors = []): self
    {
        return new self($status, [
            'success' => false,
            'data' => null,
            'message' => $message,
            'errors' => (object) $errors,
        ]);
    }
}
