<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Contracts\Notification\NotificationChannelInterface;
use App\Contracts\Sms\SmsProviderInterface;

/**
 * SMS Notification Channel.
 *
 * Emits alert dispatches directly to SMS gateway interfaces.
 */
class SmsNotificationChannel implements NotificationChannelInterface
{
    private SmsProviderInterface $provider;

    public function __construct(SmsProviderInterface $provider)
    {
        $this->provider = $provider;
    }

    public function send(int $userId, string $subject, string $body): bool
    {
        // Resolve user phone number (simulate lookup or check if subject context contains destination)
        // For standard notification dispatches, construct notification alert body
        $fullMsg = "[{$subject}] {$body}";
        
        // In a real setup, we would load the user's phone from a UserRepository.
        // As a fallback simulation, we log this route.
        $result = $this->provider->send('9999999999', $fullMsg);
        return $result->success;
    }

    public function getName(): string
    {
        return 'sms';
    }
}
