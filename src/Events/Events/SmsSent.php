<?php

declare(strict_types=1);

namespace App\Events\Events;

use App\Events\EventInterface;
use App\Domain\Common\ValueObjects\PhoneNumber;

final class SmsSent implements EventInterface
{
    private float $timestamp;

    public function __construct(
        public readonly int         $userId,
        public readonly PhoneNumber $recipient,
        public readonly string      $providerMessageId,
        public readonly float       $cost
    ) {
        $this->timestamp = microtime(true);
    }

    public function getName(): string
    {
        return 'sms.sent';
    }

    public function getTimestamp(): float
    {
        return $this->timestamp;
    }
}
