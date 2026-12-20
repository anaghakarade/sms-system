<?php

declare(strict_types=1);

namespace App\Events\Events;

use App\Events\EventInterface;

final class UserRegistered implements EventInterface
{
    private float $timestamp;

    public function __construct(
        public readonly int $userId,
        public readonly string $email
    ) {
        $this->timestamp = microtime(true);
    }

    public function getName(): string
    {
        return 'user.registered';
    }

    public function getTimestamp(): float
    {
        return $this->timestamp;
    }
}
