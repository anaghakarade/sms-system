<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment;

use App\Contracts\Payment\PaymentGatewayInterface;
use App\Contracts\Payment\OrderResult;

/**
 * Mock Gateway for local development and sandbox runs.
 */
class MockGateway implements PaymentGatewayInterface
{
    private string $keyId;

    public function __construct(string $keyId = 'mock_key_123')
    {
        $this->keyId = $keyId;
    }

    public function createOrder(int $userId, float $walletAmount, float $gst): OrderResult
    {
        $total = round($walletAmount + $gst, 2);
        $totalPaise = (int)round($total * 100);
        $orderId = 'mock_order_' . bin2hex(random_bytes(8));

        return OrderResult::ok(
            orderId:      $orderId,
            gatewayKey:   $this->keyId,
            amountPaise:  $totalPaise,
            walletAmount: $walletAmount,
            gst:          $gst,
            total:        $total,
            raw:          ['mock' => true]
        );
    }

    public function verifyPayment(string $paymentId, string $orderId, string $signature): bool
    {
        // Sandbox verification: always succeeds if paymentId begins with mock_pay_
        return str_starts_with($paymentId, 'mock_pay_') || str_starts_with($paymentId, 'pay_');
    }

    public function fetchOrder(string $orderId): array
    {
        return [
            'id' => $orderId,
            'amount' => 1000,
            'notes' => [
                'user_id' => '1',
                'wallet_amount' => '10.00',
                'gst' => '1.80',
                'total' => '11.80'
            ]
        ];
    }

    public function getName(): string
    {
        return 'mock';
    }
}
