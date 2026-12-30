<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Observer hub for domain events (FR-19, FR-35).
 *
 * Modules dispatch an event object from App\Events\*. When called inside
 * Database::getInstance()->transaction(), listeners run only after the
 * outermost transaction commits (via Database::afterCommit()).
 *
 * STUB until M3-05: accepts any event and does nothing.
 */
final class EventDispatcher
{
    /**
     * Dispatches a domain event to its registered listeners.
     * Inside an open transaction, delivery waits until after commit.
     */
    public static function dispatch(object $event): void
    {
    }
}
