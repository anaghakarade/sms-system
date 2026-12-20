<?php

declare(strict_types=1);

namespace App\Domain\Common\ValueObjects;

use InvalidArgumentException;

/**
 * PhoneNumber Value Object.
 *
 * WHY: Validates phone number input at the domain boundary rather than passing
 * primitive strings. Ensures consistent 10-digit format.
 *
 * Domain-Driven Design: Reusable domain-wide validity.
 */
final class PhoneNumber
{
    private string $value;

    public function __construct(string $phone)
    {
        $cleaned = preg_replace('/[^0-9]/', '', $phone);
        if ($cleaned === null || strlen($cleaned) !== 10) {
            throw new InvalidArgumentException('Phone number must be a valid 10-digit numeric string.');
        }
        $this->value = $cleaned;
    }

    /**
     * Get the raw 10-digit number.
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Format number as +91 XXXXX XXXXX (India standard).
     */
    public function getFormatted(): string
    {
        return '+91 ' . substr($this->value, 0, 5) . ' ' . substr($this->value, 5);
    }

    /**
     * Compare equality with another PhoneNumber.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
