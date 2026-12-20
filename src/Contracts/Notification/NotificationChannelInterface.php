<?php

declare(strict_types=1);

namespace App\Contracts\Notification;

/**
 * Notification Channel abstraction.
 *
 * WHY: Decouples the NotificationManager from specific delivery channels.
 * Allows routing notifications to SMS, Email, Dashboard Logs, Webhooks,
 * Telegram, WhatsApp, etc.
 *
 * SOLID: Interface Segregation.
 */
interface NotificationChannelInterface
{
    /**
     * Dispatch a notification payload to the given user ID.
     *
     * @param int $userId The recipient's user ID.
     * @param string $subject The title or subject.
     * @param string $body The content of the notification.
     * @return bool True if successfully dispatched/sent.
     */
    public function send(int $userId, string $subject, string $body): bool;

    /**
     * Return the unique identifier for this channel (e.g. 'sms', 'email', 'dashboard').
     */
    public function getName(): string;
}
