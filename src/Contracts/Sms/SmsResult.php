<?php

declare(strict_types=1);

namespace App\Contracts\Sms;

/**
 * Value object returned by every SMS provider after a send attempt.
 *
 * Immutable by design — created once by the provider, read everywhere else.
 */
final class SmsResult
{
    public function __construct(
        public readonly bool   $success,
        public readonly string $providerName,
        public readonly string $providerMessageId = '',
        public readonly string $errorMessage      = '',
        public readonly array  $raw               = [],   // raw provider response
    ) {}

    public static function ok(string $provider, string $messageId = '', array $raw = []): self
    {
        return new self(
            success:          true,
            providerName:     $provider,
            providerMessageId: $messageId,
            raw:              $raw,
        );
    }

    public static function fail(string $provider, string $error, array $raw = []): self
    {
        return new self(
            success:      false,
            providerName: $provider,
            errorMessage: $error,
            raw:          $raw,
        );
    }
}
