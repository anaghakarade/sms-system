<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * DTO for SMS delivery outcome responses.
 */
final class SmsResponseDTO
{
    public function __construct(
        public readonly bool   $success,
        public readonly string $message,
        public readonly int    $recipientCount,
        public readonly float  $cost,
        public readonly float  $remainingBalance,
    ) {}
}
