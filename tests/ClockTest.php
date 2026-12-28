<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Clock;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClockTest extends TestCase
{
    protected function tearDown(): void
    {
        Clock::fix(null);
    }

    public function testRealTimeIsVietnamTime(): void
    {
        Clock::fix(null);
        self::assertSame('+07:00', Clock::now()->format('P'));
        self::assertEqualsWithDelta(time(), Clock::now()->getTimestamp(), 2);
    }

    public function testClockCanBeStopped(): void
    {
        Clock::fix('2027-01-05 08:00:00');
        self::assertSame('2027-01-05T08:00:00+07:00', Clock::now()->format('c'));
    }

    #[DataProvider('invalidTimes')]
    public function testInvalidTimeIsRefused(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        Clock::fix($value);
    }

    /** @return list<array{string}> */
    public static function invalidTimes(): array
    {
        return [['2027-02-31 08:00:00'], ['2027-01-05'], ['tomorrow']];
    }
}
