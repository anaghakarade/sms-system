<?php

declare(strict_types=1);

namespace App\DTO;

use App\Domain\Common\ValueObjects\TransactionReference;

/**
 * DTO for validating and handling gateway payment callbacks.
 */
final class PaymentVerificationDTO
{
    public function __construct(
        public readonly TransactionReference $paymentId,
        public readonly string               $orderId,
        public readonly string               $signature,
    ) {}

    public static function fromArray(array $data): self
    {
        $paymentId = trim($data['payment_id'] ?? '');
        $orderId = trim($data['order_id'] ?? '');
        $signature = trim($data['signature'] ?? '');

        return new self(
            new TransactionReference($paymentId),
            $orderId,
            $signature
        );
    }
}
