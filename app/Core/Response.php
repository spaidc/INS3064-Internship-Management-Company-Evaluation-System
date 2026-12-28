<?php

declare(strict_types=1);

namespace App\Core;

/** What every controller returns. API answers all have the same four keys (spec 8.4). */
final class Response
{
    /**
     * @param array<string, string> $headers
     * @param array{success: bool, data: mixed, message: string, errors: object}|null $payload only for JSON
     */
    private function __construct(
        public readonly int $status,
        public readonly string $body,
        public readonly array $headers,
        public readonly ?array $payload = null,
    ) {
    }

    /** Use status 201 when something was created. */
    public static function ok(mixed $data = null, string $message = '', int $status = 200): self
    {
        return self::json($status, true, $data, $message, []);
    }

    /** @param array<string, string> $errors field name => error, for example ['position_id' => 'FULL'] */
    public static function error(string $message, int $status, array $errors = []): self
    {
        return self::json($status, false, null, $message, $errors);
    }

    /**
     * An HTML page from app/Views. The default layout comes with M4-03.
     *
     * @param array<string, mixed> $data
     */
    public static function view(
        string $template,
        array $data = [],
        ?string $layout = 'layouts/main',
        int $status = 200,
    ): self {
        return new self($status, View::render($template, $data, $layout), [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }

    /** @param string $path a path in this project, for example "/login" */
    public static function redirect(string $path): self
    {
        return new self(302, '', ['Location' => Url::to($path)]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        // Pages hold personal data: the browser must not show them again after logout.
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }

    /** @param array<string, string> $errors */
    private static function json(int $status, bool $success, mixed $data, string $message, array $errors): self
    {
        $payload = [
            'success' => $success,
            'data' => $data,
            'message' => $message,
            'errors' => (object) $errors,
        ];
        $body = json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return new self($status, $body, ['Content-Type' => 'application/json; charset=utf-8'], $payload);
    }
}
