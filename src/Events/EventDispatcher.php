<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Lightweight in-process Event Dispatcher.
 *
 * WHY: Decouples domain services. Enables secondary actions (logging, notifications,
 * metrics) to execute as side effects of core operations.
 *
 * SOLID: Open-Closed Principle. To add new behavior (e.g. email alert on high recharge),
 * write a new Listener, register it, without modifying WalletService.
 */
class EventDispatcher
{
    /**
     * @var array<string, ListenerInterface[]>
     */
    private array $listeners = [];

    /**
     * Register a listener for a specific event name.
     */
    public function listen(string $eventName, ListenerInterface $listener): void
    {
        $this->listeners[$eventName][] = $listener;
    }

    /**
     * Dispatch an event to all registered listeners.
     */
    public function dispatch(EventInterface $event): void
    {
        $name = $event->getName();
        if (!isset($this->listeners[$name])) {
            return;
        }

        foreach ($this->listeners[$name] as $listener) {
            try {
                $listener->handle($event);
            } catch (\Throwable $e) {
                // Fail-safe: prevent secondary listener failures from crashing the core transaction.
                // In production, log to error diagnostic channel.
                error_log(sprintf(
                    '[EventDispatcher] Listener "%s" failed for event "%s": %s',
                    get_class($listener),
                    $name,
                    $e->getMessage()
                ));
            }
        }
    }
}
