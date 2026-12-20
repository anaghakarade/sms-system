<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Interface that all domain events must implement.
 *
 * WHY: Event-driven architecture. Decouples business processes.
 * Instead of SmsService directly invoking Logger, it publishes an SmsQueued event.
 */
interface EventInterface
{
    /**
     * Get the unique event identifier (e.g., "user.registered").
     */
    public function getName(): string;

    /**
     * Get the timestamp when the event was created.
     */
    public function getTimestamp(): float;
}
