<?php

declare(strict_types=1);

namespace App\Domain\Common\ValueObjects;

use InvalidArgumentException;

/**
 * TransactionReference Value Object.
 *
 * WHY: Enforces structural rules and patterns on transaction references
 * (e.g. Razorpay payment ID, manual credit code, system-generated tracking IDs).
 */
final class TransactionReference
{
    private string $reference;

    public function __construct(string $reference)
    {
        $trimmed = trim($reference);
        if (empty($trimmed)) {
            throw new InvalidArgumentException('Transaction reference cannot be blank.');
        }
        if (strlen($trimmed) > 100) {
            throw new InvalidArgumentException('Transaction reference is too long.');
        }
        $this->reference = $trimmed;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    /**
     * Check if the reference represents a manual admin adjustment.
     */
    public function isManualAdjustment(): bool
    {
        return str_starts_with($this->reference, 'MANUAL_');
    }

    /**
     * Check if the reference is a Razorpay payment token.
     */
    public function isRazorpay(): bool
    {
        return str_starts_with($this->reference, 'pay_');
    }

    public function equals(self $other): bool
    {
        return $this->reference === $other->reference;
    }

    public function __toString(): string
    {
        return $this->reference;
    }
}
