<?php

declare(strict_types=1);

namespace App\Contracts\Payment;

/**
 * Immutable value object returned after a payment order is created.
 */
final class OrderResult
{
    public function __construct(
        public readonly bool   $success,
        public readonly string $orderId       = '',
        public readonly string $gatewayKey    = '',
        public readonly int    $amountPaise   = 0,    // amount in smallest currency unit
        public readonly float  $walletAmount  = 0.0,
        public readonly float  $gst           = 0.0,
        public readonly float  $total         = 0.0,
        public readonly string $currency      = 'INR',
        public readonly string $errorMessage  = '',
        public readonly array  $raw           = [],
    ) {}

    public static function ok(
        string $orderId,
        string $gatewayKey,
        int    $amountPaise,
        float  $walletAmount,
        float  $gst,
        float  $total,
        string $currency = 'INR',
        array  $raw      = [],
    ): self {
        return new self(
            success:      true,
            orderId:      $orderId,
            gatewayKey:   $gatewayKey,
            amountPaise:  $amountPaise,
            walletAmount: $walletAmount,
            gst:          $gst,
            total:        $total,
            currency:     $currency,
            raw:          $raw,
        );
    }

    public static function fail(string $error, array $raw = []): self
    {
        return new self(success: false, errorMessage: $error, raw: $raw);
    }
}
