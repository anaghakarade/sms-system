<?php

declare(strict_types=1);

namespace App\Domain\Common\ValueObjects;

use InvalidArgumentException;

/**
 * ApiKey Value Object.
 *
 * WHY: Validates and holds credentials for API access.
 * Typically formatted as "sf_live_[32 hex characters]" or similar.
 */
final class ApiKey
{
    private string $key;

    public function __construct(string $key)
    {
        $trimmed = trim($key);
        // Standard shape: prefix sf_live_ followed by 32 hex or alphanumeric characters
        if (!preg_match('/^sf_live_[a-f0-9]{32}$/', $trimmed)) {
            throw new InvalidArgumentException('Invalid API Key format.');
        }
        $this->key = $trimmed;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * Get key prefix for database indexing and identification without exposing full secret.
     */
    public function getPrefix(): string
    {
        return substr($this->key, 0, 12); // e.g. "sf_live_abcd"
    }

    /**
     * Generate a SHA-256 hash of the API key for secure storage.
     */
    public function getHash(): string
    {
        return hash('sha256', $this->key);
    }

    public function equals(self $other): bool
    {
        return $this->key === $other->key;
    }

    public function __toString(): string
    {
        return $this->key;
    }

    /**
     * Factory to generate a new cryptographically secure API key.
     */
    public static function generate(): self
    {
        $randomHex = bin2hex(random_bytes(16)); // 32 characters
        return new self('sf_live_' . $randomHex);
    }
}
