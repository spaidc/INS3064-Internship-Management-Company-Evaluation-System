<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;

/** What the browser sent. Controllers read it here, never from $_GET, $_POST or $_SERVER. */
final class Request
{
    /**
     * @param string $path without the folder the project is installed in, for example /api/programs/3
     * @param array<string, mixed> $query
     * @param array<string, mixed> $form fields of a normal HTML form
     * @param array<string, string> $headers names in lower case
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query = [],
        private readonly array $form = [],
        private readonly string $body = '',
        private readonly array $headers = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $headers = ['content-type' => (string) ($_SERVER['CONTENT_TYPE'] ?? '')];
        foreach ($_SERVER as $name => $value) {
            if (str_starts_with((string) $name, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($name, 5)))] = (string) $value;
            }
        }

        $path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'], 2)[0]);
        $path = substr($path, strlen(Url::base()));

        return new self(
            // HEAD is a GET without the body, which Apache leaves out by itself.
            $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'],
            '/' . trim($path, '/'),
            $_GET,
            $_POST,
            (string) file_get_contents('php://input'),
            $headers,
        );
    }

    /** True for /api/..., where every answer is JSON, errors included. */
    public function isApi(): bool
    {
        return $this->path === '/api' || str_starts_with($this->path, '/api/');
    }

    /** One value from the URL, such as ?status=PENDING. A value that is not text counts as missing. */
    public function query(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? null;

        return is_string($value) ? trim($value) : $default;
    }

    /**
     * All fields the user sent, from JSON or from a form. Not checked yet.
     *
     * @return array<string, mixed>
     */
    public function input(): array
    {
        if (!str_starts_with(strtolower($this->header('Content-Type')), 'application/json')) {
            return $this->form;
        }
        if (trim($this->body) === '') {
            return [];
        }

        $data = json_decode($this->body, true);
        if (!is_array($data)) {
            throw new HttpException(422, 'Dữ liệu gửi lên không đúng định dạng JSON.');
        }

        return $data;
    }

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }
}
