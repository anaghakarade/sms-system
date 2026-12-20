<?php

declare(strict_types=1);

namespace App\Domain\Common\ValueObjects;

use InvalidArgumentException;

/**
 * SmsMessage Value Object.
 *
 * WHY: Enforces message content validation rules (e.g. length limits, blank checks)
 * and calculates SMS parts/segments (GSM 7-bit character chunks).
 */
final class SmsMessage
{
    private string $content;

    public function __construct(string $content)
    {
        $trimmed = trim($content);
        if (empty($trimmed)) {
            throw new InvalidArgumentException('SMS message content cannot be empty.');
        }
        if (strlen($trimmed) > 1600) { // arbitrary enterprise cap to prevent buffer abuse
            throw new InvalidArgumentException('SMS message content exceeds maximum length of 1600 characters.');
        }
        $this->content = $trimmed;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Calculate SMS segments.
     * Standard GSM 7-bit segment:
     * - Up to 160 chars = 1 SMS
     * - Over 160 chars = segments of 153 chars (due to concatenation headers)
     */
    public function getSegmentCount(): int
    {
        $len = mb_strlen($this->content, 'UTF-8');
        if ($len <= 160) {
            return 1;
        }
        return (int)ceil($len / 153);
    }

    public function equals(self $other): bool
    {
        return $this->content === $other->content;
    }

    public function __toString(): string
    {
        return $this->content;
    }
}
