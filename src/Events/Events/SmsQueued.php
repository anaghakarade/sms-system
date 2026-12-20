<?php

declare(strict_types=1);

namespace App\Events\Events;

use App\Events\EventInterface;
use App\Domain\Common\ValueObjects\PhoneNumber;
use App\Domain\Common\ValueObjects\SmsMessage;

final class SmsQueued implements EventInterface
{
    private float $timestamp;

    public function __construct(
        public readonly int         $userId,
        public readonly PhoneNumber $recipient,
        public readonly SmsMessage  $message,
        public readonly int         $jobId
    ) {
        $this->timestamp = microtime(true);
    }

    public function getName(): string
    {
        return 'sms.queued';
    }

    public function getTimestamp(): float
    {
        return $this->timestamp;
    }
}
