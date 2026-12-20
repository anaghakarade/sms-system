<?php

declare(strict_types=1);

namespace App\Events\Events;

use App\Events\EventInterface;
use App\Domain\Common\ValueObjects\Money;

final class WalletRecharged implements EventInterface
{
    private float $timestamp;

    public function __construct(
        public readonly int    $userId,
        public readonly Money  $amount,
        public readonly string $referenceId
    ) {
        $this->timestamp = microtime(true);
    }

    public function getName(): string
    {
        return 'wallet.recharged';
    }

    public function getTimestamp(): float
    {
        return $this->timestamp;
    }
}
