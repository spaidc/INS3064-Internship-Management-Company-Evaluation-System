<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Reads settings from config/.env. Used by the files in config/ only.
 */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    /**
     * One KEY=value per line. Lines starting with # are comments.
     * Everything after the first = is the value, so passwords may contain = or #.
     */
    public static function load(string $path): void
    {
        $lines = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES) : false;
        if ($lines === false) {
            throw new RuntimeException('Missing config/.env. Copy config/.env.example to config/.env.');
        }

        self::$values = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $value = trim($value);
            if (preg_match('/^"(.*)"$/', $value, $match) === 1) {
                $value = $match[1];
            }
            self::$values[trim($key)] = $value;
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        return self::$values[$key] ?? $default;
    }
}
