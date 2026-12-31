<?php

declare(strict_types=1);

namespace App\Core;

use App\Events\AnnouncementPosted;
use App\Events\ApplicationApproved;
use App\Events\ApplicationRejected;
use App\Events\AssignmentCancelled;
use App\Events\AssignmentChanged;
use App\Events\AssignmentCreated;
use App\Events\AssignmentIncomplete;
use App\Events\GradePublished;
use App\Events\JournalReviewed;
use App\Events\PositionFilled;
use App\Events\ProposalReviewed;
use App\Listeners\NotificationListener;
use Throwable;

/**
 * Observer hub for domain events (FR-19, FR-35).
 *
 * Modules dispatch an event object from App\Events\*. When called inside
 * Database::getInstance()->transaction(), listeners run only after the
 * outermost transaction commits (via Database::afterCommit()).
 */
final class EventDispatcher
{
    /** @var list<class-string> */
    private const NOTIFICATION_EVENTS = [
        ApplicationApproved::class,
        ApplicationRejected::class,
        PositionFilled::class,
        AssignmentCreated::class,
        AssignmentChanged::class,
        AssignmentCancelled::class,
        AssignmentIncomplete::class,
        ProposalReviewed::class,
        JournalReviewed::class,
        GradePublished::class,
        AnnouncementPosted::class,
    ];

    /** @var array<string, list<callable(object): void>> */
    private static array $listeners = [];

    private static bool $defaultsLoaded = false;

    /** @var (callable(callable(): void): void)|null */
    private static $deferrer = null;

    /**
     * Registers a listener for one event class, or '*' for every event.
     *
     * @param callable(object): void $listener
     */
    public static function listen(string $eventClass, callable $listener): void
    {
        self::bootDefaults();
        self::$listeners[$eventClass][] = $listener;
    }

    /**
     * Dispatches a domain event to its registered listeners.
     * Inside an open transaction, delivery waits until after commit.
     */
    public static function dispatch(object $event): void
    {
        self::bootDefaults();
        $handlers = array_merge(
            self::$listeners[$event::class] ?? [],
            self::$listeners['*'] ?? []
        );
        if ($handlers === []) {
            return;
        }

        $deliver = static function () use ($event, $handlers): void {
            foreach ($handlers as $handler) {
                try {
                    $handler($event);
                } catch (Throwable $e) {
                    error_log('Event listener failed for ' . $event::class . ': ' . $e);
                }
            }
        };

        if (self::$deferrer !== null) {
            (self::$deferrer)($deliver);
            return;
        }

        Database::getInstance()->afterCommit($deliver);
    }

    /**
     * Replaces how deferred callbacks are scheduled (for tests without a database).
     * Pass null to return to Database::getInstance()->afterCommit().
     *
     * @param (callable(callable(): void): void)|null $deferrer
     */
    public static function setDeferrer(?callable $deferrer): void
    {
        self::$deferrer = $deferrer;
    }

    /**
     * Clears registered listeners. Pass false in tests that only want custom listeners.
     */
    public static function reset(bool $withDefaults = true): void
    {
        self::$listeners = [];
        self::$deferrer = null;
        self::$defaultsLoaded = !$withDefaults;
    }

    private static function bootDefaults(): void
    {
        if (self::$defaultsLoaded) {
            return;
        }
        self::$defaultsLoaded = true;

        $handler = static function (object $event): void {
            (new NotificationListener())->handle($event);
        };
        foreach (self::NOTIFICATION_EVENTS as $eventClass) {
            self::$listeners[$eventClass][] = $handler;
        }
    }
}
