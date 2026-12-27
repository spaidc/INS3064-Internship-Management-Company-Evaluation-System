<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * The only source of "now". Never use NOW(), CURDATE() or new DateTime() elsewhere.
 */
final class Clock
{
    public const TIME_ZONE = 'Asia/Ho_Chi_Minh';

    private static ?DateTimeImmutable $fixed = null;

    /** Whole seconds, because DATETIME columns do not store fractions. */
    public static function now(): DateTimeImmutable
    {
        if (self::$fixed !== null) {
            return self::$fixed;
        }

        $now = new DateTimeImmutable('now', new DateTimeZone(self::TIME_ZONE));

        return $now->setTime((int) $now->format('H'), (int) $now->format('i'), (int) $now->format('s'));
    }

    /**
     * Stops the clock at "YYYY-MM-DD HH:MM:SS", for testing deadlines. null starts it again.
     * On a local machine, set APP_FIXED_NOW in config/.env instead of calling this.
     */
    public static function fix(?string $dateTime): void
    {
        if ($dateTime === null) {
            self::$fixed = null;
            return;
        }

        $format = 'Y-m-d H:i:s';
        $fixed = DateTimeImmutable::createFromFormat('!' . $format, $dateTime, new DateTimeZone(self::TIME_ZONE));
        // The second check refuses dates such as 2027-02-31, which PHP would move to March.
        if ($fixed === false || $fixed->format($format) !== $dateTime) {
            throw new InvalidArgumentException("Invalid fixed time \"$dateTime\". Use YYYY-MM-DD HH:MM:SS.");
        }
        self::$fixed = $fixed;
    }
}
