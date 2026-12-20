<?php

declare(strict_types=1);

namespace App\Domain\Common\ValueObjects;

use InvalidArgumentException;

/**
 * EmailAddress Value Object.
 *
 * WHY: Ensures that any email string passed through the system is structurally sound.
 * Encapsulates sanitization and standard verification.
 */
final class EmailAddress
{
    private string $value;

    public function __construct(string $email)
    {
        $trimmed = trim(strtolower($email));
        if (empty($trimmed) || !filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address structure.');
        }
        $this->value = $trimmed;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Get email masked for privacy (e.g. j***@domain.com).
     */
    public function getMasked(): string
    {
        $parts = explode('@', $this->value);
        $name = $parts[0];
        $domain = $parts[1] ?? '';
        $maskedName = substr($name, 0, 1) . str_repeat('*', max(1, strlen($name) - 2)) . substr($name, -1);
        return $maskedName . '@' . $domain;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
