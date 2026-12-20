<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Interface for all event listeners.
 */
interface ListenerInterface
{
    /**
     * Handle the dispatched event.
     */
    public function handle(EventInterface $event): void;
}
