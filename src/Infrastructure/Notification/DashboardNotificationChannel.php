<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Contracts\Notification\NotificationChannelInterface;
use App\Contracts\Logging\LoggerInterface;

/**
 * Dashboard Notification Channel.
 *
 * Appends system notifications to database/file logs for web viewing.
 */
class DashboardNotificationChannel implements NotificationChannelInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function send(int $userId, string $subject, string $body): bool
    {
        $this->logger->info("User notification pushed: user_id={userId} subject={subject} details={body}", [
            'userId' => $userId,
            'subject' => $subject,
            'body' => $body
        ]);
        return true;
    }

    public function getName(): string
    {
        return 'dashboard';
    }
}
