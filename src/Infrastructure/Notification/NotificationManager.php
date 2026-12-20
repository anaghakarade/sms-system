<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Contracts\Notification\NotificationChannelInterface;
use InvalidArgumentException;

/**
 * Notification Manager.
 *
 * Coordinates multi-channel notifications (SMS, email, web alerts, etc.).
 *
 * SOLID: Open-Closed Principle. Channels can be dynamically added or modified.
 */
class NotificationManager
{
    /**
     * @var array<string, NotificationChannelInterface>
     */
    private array $channels = [];

    /**
     * Register a notification channel.
     */
    public function registerChannel(NotificationChannelInterface $channel): void
    {
        $this->channels[$channel->getName()] = $channel;
    }

    /**
     * Dispatch notification payload across one or more channels.
     *
     * @param int $userId The target recipient.
     * @param string $subject Subject line.
     * @param string $body Body text.
     * @param array<string> $targetChannels Slugs of channels to dispatch to (e.g. ['dashboard', 'sms']).
     */
    public function send(int $userId, string $subject, string $body, array $targetChannels): void
    {
        foreach ($targetChannels as $channelName) {
            if (!isset($this->channels[$channelName])) {
                throw new InvalidArgumentException("Notification channel [{$channelName}] is not registered.");
            }
            $this->channels[$channelName]->send($userId, $subject, $body);
        }
    }
}
