<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use DateTimeImmutable;

/**
 * Checks input and collects every error, so the form can show them all at once:
 *
 *   $v = new Validator($request->input());
 *   $data = [
 *       'program_code' => $v->text('program_code', 30),
 *       'department_name' => $v->text('department_name', 200, required: false),
 *   ];
 *   $v->finish();
 *
 * Each method returns the clean value. It returns null for an empty optional field, and
 * also after an error, so use the values only after finish().
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @param array<string, mixed> $input */
    public function __construct(private readonly array $input)
    {
    }

    /** @param int $max most characters, the same as the column in schema.sql */
    public function text(string $field, int $max, bool $required = true): ?string
    {
        $value = $this->value($field, $required);
        if ($value === null) {
            return null;
        }
        if (mb_strlen($value) > $max) {
            return $this->error($field, "Tối đa $max ký tự.");
        }

        return $value;
    }

    public function email(string $field, bool $required = true): ?string
    {
        $value = $this->text($field, 255, $required);
        if ($value !== null && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return $this->error($field, 'Email không hợp lệ.');
        }

        return $value;
    }

    /** Exactly as typed, because spaces belong to a password. */
    public function password(string $field): ?string
    {
        $value = $this->input[$field] ?? '';
        if (!is_string($value) || str_contains($value, "\0")) {
            return $this->error($field, 'Giá trị không hợp lệ.');
        }

        return $value === '' ? $this->error($field, 'Không được để trống.') : $value;
    }

    /** Only http and https, because "javascript:" in a link would run code. */
    public function url(string $field, int $max = 255, bool $required = true): ?string
    {
        $value = $this->text($field, $max, $required);
        if (
            $value !== null
            && (preg_match('#^https?://#i', $value) !== 1 || filter_var($value, FILTER_VALIDATE_URL) === false)
        ) {
            return $this->error($field, 'Địa chỉ web phải bắt đầu bằng http:// hoặc https://.');
        }

        return $value;
    }

    public function int(string $field, int $min, int $max, bool $required = true): ?int
    {
        $value = $this->value($field, $required);
        if ($value === null) {
            return null;
        }
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($number === false) {
            return $this->error($field, "Phải là số nguyên từ $min đến $max.");
        }

        return $number;
    }

    /** The ID of another record. Whether that record exists is for the service to check. */
    public function id(string $field, bool $required = true): ?int
    {
        $value = $this->value($field, $required);
        if ($value === null) {
            return null;
        }

        return self::toId($value) ?? $this->error($field, 'Lựa chọn không hợp lệ.');
    }

    /**
     * A list of different IDs, for example the programs of a position.
     *
     * @return list<int>|null
     */
    public function ids(string $field, bool $required = true): ?array
    {
        $values = $this->input[$field] ?? [];
        if ($values === [] || $values === '') {
            return $required ? $this->error($field, 'Hãy chọn ít nhất một mục.') : [];
        }

        $ids = [];
        foreach (is_array($values) ? $values : [null] as $value) {
            $id = is_int($value) || is_string($value) ? self::toId((string) $value) : null;
            if ($id === null) {
                return $this->error($field, 'Lựa chọn không hợp lệ.');
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }

    /** A number with at most two decimals, such as a score. It stays text, so nothing is rounded. */
    public function decimal(string $field, int $min, int $max, bool $required = true): ?string
    {
        $value = $this->value($field, $required);
        if ($value === null) {
            return null;
        }
        if (preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $value) !== 1 || (float) $value < $min || (float) $value > $max) {
            return $this->error($field, "Phải là số từ $min đến $max, tối đa 2 chữ số thập phân.");
        }

        return $value;
    }

    /** A checkbox. A missing value is an error, because the form always sends true or false. */
    public function bool(string $field): ?bool
    {
        return match ($this->input[$field] ?? null) {
            true, 1, '1' => true,
            false, 0, '0' => false,
            default => $this->error($field, 'Lựa chọn không hợp lệ.'),
        };
    }

    /**
     * One of the values in spec 5.3, spelled exactly the same.
     *
     * @param list<string> $allowed
     */
    public function oneOf(string $field, array $allowed, bool $required = true): ?string
    {
        $value = $this->value($field, $required);
        if ($value !== null && !in_array($value, $allowed, true)) {
            return $this->error($field, 'Lựa chọn không hợp lệ.');
        }

        return $value;
    }

    /** From <input type="date">. Returns YYYY-MM-DD. */
    public function date(string $field, bool $required = true): ?string
    {
        $value = $this->value($field, $required);
        if ($value === null) {
            return null;
        }

        return self::toDateTime($value, 'Y-m-d')?->format('Y-m-d')
            ?? $this->error($field, 'Ngày không hợp lệ.');
    }

    /** From <input type="datetime-local">, or text from the database. Returns YYYY-MM-DD HH:MM:SS. */
    public function dateTime(string $field, bool $required = true): ?string
    {
        $value = $this->value($field, $required);
        if ($value === null) {
            return null;
        }
        $value = str_replace('T', ' ', $value);
        $time = self::toDateTime($value, 'Y-m-d H:i') ?? self::toDateTime($value, 'Y-m-d H:i:s');

        return $time?->format('Y-m-d H:i:s') ?? $this->error($field, 'Thời gian không hợp lệ.');
    }

    /** Adds an error found by the caller, such as an end date before the start date. */
    public function error(string $field, string $message): null
    {
        $this->errors[$field] ??= $message;

        return null;
    }

    /** @throws HttpException 422 with one message per wrong field */
    public function finish(): void
    {
        if ($this->errors !== []) {
            throw new HttpException(422, 'Vui lòng kiểm tra lại thông tin đã nhập.', $this->errors);
        }
    }

    /** The value as trimmed text, or null when it is empty or cannot be text. */
    private function value(string $field, bool $required): ?string
    {
        $value = $this->input[$field] ?? '';
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return $this->error($field, 'Giá trị không hợp lệ.');
        }

        $value = trim($value);
        if ($value === '') {
            return $required ? $this->error($field, 'Không được để trống.') : null;
        }

        return $value;
    }

    private static function toId(string $value): ?int
    {
        // 4294967295 is the largest INT UNSIGNED.
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);

        return $id === false ? null : $id;
    }

    private static function toDateTime(string $value, string $format): ?DateTimeImmutable
    {
        $time = DateTimeImmutable::createFromFormat('!' . $format, $value);

        // PHP would move 2027-02-31 to March, so compare with the original text.
        return $time !== false && $time->format($format) === $value ? $time : null;
    }
}
