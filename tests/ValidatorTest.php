<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Exceptions\HttpException;
use App\Core\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    /** @param list<mixed> $args */
    #[DataProvider('goodValues')]
    public function testGoodValues(string $rule, array $args, mixed $input, mixed $expected): void
    {
        $v = new Validator(['f' => $input]);
        self::assertSame($expected, $v->$rule('f', ...$args));
        $v->finish();
    }

    /** @return list<array{string, list<mixed>, mixed, mixed}> */
    public static function goodValues(): array
    {
        return [
            ['text', [5], '  Hữu ế ', 'Hữu ế'],
            ['text', [5], 123, '123'],
            ['text', [5, false], '  ', null],
            ['text', [5, false], null, null],
            ['email', [], 'an@example.com', 'an@example.com'],
            ['url', [], 'https://example.com/a?b=1', 'https://example.com/a?b=1'],
            ['int', [0, 10], '0', 0],
            ['int', [0, 10], 10, 10],
            ['id', [], '7', 7],
            ['ids', [], ['2', 1, 2], [2, 1]],
            ['ids', [false], [], []],
            ['decimal', [0, 100], 85.2, '85.2'],
            ['decimal', [0, 100], '100.00', '100.00'],
            ['decimal', [0, 100], 0, '0'],
            ['bool', [], false, false],
            ['bool', [], '1', true],
            ['oneOf', [['DRAFT', 'OPEN']], 'OPEN', 'OPEN'],
            ['date', [], '2028-02-29', '2028-02-29'],
            ['dateTime', [], '2027-01-05T08:30', '2027-01-05 08:30:00'],
            ['dateTime', [], '2027-01-05 08:30:15', '2027-01-05 08:30:15'],
        ];
    }

    /** @param list<mixed> $args */
    #[DataProvider('badValues')]
    public function testBadValues(string $rule, array $args, mixed $input): void
    {
        $v = new Validator(['f' => $input]);
        self::assertNull($v->$rule('f', ...$args));
        $this->expectException(HttpException::class);
        $v->finish();
    }

    /** @return list<array{string, list<mixed>, mixed}> */
    public static function badValues(): array
    {
        return [
            ['text', [5], '   '],
            ['text', [5], null],
            ['text', [5], '123456'],
            ['text', [5], ['a']],
            ['text', [5, false], ['a']],
            ['text', [5], "\xff"],
            ['email', [], 'an@'],
            ['url', [], 'javascript://example.com/%0aalert(1)'],
            ['url', [], 'example.com'],
            ['int', [0, 10], '11'],
            ['int', [0, 10], '1.5'],
            ['int', [0, 10], 'abc'],
            ['int', [0, 10], true],
            ['id', [], 0],
            ['id', [], '4294967296'],
            ['ids', [], []],
            ['ids', [], '1'],
            ['ids', [], [1, 'x']],
            ['ids', [], [[1]]],
            ['decimal', [0, 100], '100.01'],
            ['decimal', [0, 100], '-1'],
            ['decimal', [0, 100], '85.123'],
            ['decimal', [0, 100], '1e1'],
            ['decimal', [0, 100], 'abc'],
            ['bool', [], null],
            ['bool', [], 'yes'],
            ['oneOf', [['DRAFT', 'OPEN']], 'open'],
            ['date', [], '2027-02-31'],
            ['date', [], '05/01/2027'],
            ['dateTime', [], '2027-01-05'],
            ['dateTime', [], '2027-01-05T25:00'],
        ];
    }

    public function testAllErrorsAreReportedTogether(): void
    {
        $v = new Validator(['name' => '', 'email' => 'x']);
        $v->text('name', 10);
        $v->email('email');
        $v->error('email', 'Only the first error of a field is kept');
        $v->error('end', 'Too early');
        try {
            $v->finish();
            self::fail('No exception');
        } catch (HttpException $e) {
            self::assertSame(422, $e->status);
            self::assertSame(
                ['name' => 'Không được để trống.', 'email' => 'Email không hợp lệ.', 'end' => 'Too early'],
                $e->errors
            );
        }
    }
}
