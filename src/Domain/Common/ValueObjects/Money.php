<?php

declare(strict_types=1);

namespace App\Domain\Common\ValueObjects;

use InvalidArgumentException;

/**
 * Money Value Object.
 *
 * WHY: Prevents floating point math inaccuracies and checks negative balances.
 * Encourages clean modeling of wallet and transaction amounts.
 */
final class Money
{
    private float $amount;
    private string $currency;

    public function __construct(float $amount, string $currency = 'INR')
    {
        if ($amount < 0.0) {
            throw new InvalidArgumentException('Monetary values cannot be negative.');
        }
        $this->amount = round($amount, 2);
        $this->currency = $currency;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Format as currency symbol + amount (e.g. ₹150.00).
     */
    public function getFormatted(): string
    {
        $symbol = $this->currency === 'INR' ? '₹' : $this->currency . ' ';
        return $symbol . number_format($this->amount, 2);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);
        return new self($this->amount + $other->amount, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);
        if ($this->amount < $other->amount) {
            throw new InvalidArgumentException('Insufficient funds: Resulting monetary value would be negative.');
        }
        return new self($this->amount - $other->amount, $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException('Cannot operate on mismatched currencies: ' . $this->currency . ' and ' . $other->currency);
        }
    }

    public function __toString(): string
    {
        return (string)$this->amount;
    }
}
