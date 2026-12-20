<?php

declare(strict_types=1);

namespace App\DTO;

use App\Domain\Common\ValueObjects\Money;

/**
 * DTO for initiating a wallet recharge order.
 */
final class WalletRechargeDTO
{
    public function __construct(
        public readonly Money $amount,
        public readonly float $gstPercent,
    ) {}

    public static function fromArray(array $data, float $gstPercent): self
    {
        $amountRaw = (float)($data['amount'] ?? 0.0);
        return new self(
            new Money($amountRaw),
            $gstPercent
        );
    }
}
