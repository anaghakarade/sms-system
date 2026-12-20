<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment;

use App\Contracts\Payment\PaymentGatewayInterface;
use App\Contracts\Payment\OrderResult;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

/**
 * Razorpay Payment Gateway driver.
 */
class RazorpayGateway implements PaymentGatewayInterface
{
    private string $keyId;
    private string $keySecret;

    public function __construct(string $keyId, string $keySecret)
    {
        $this->keyId = $keyId;
        $this->keySecret = $keySecret;
    }

    public function createOrder(int $userId, float $walletAmount, float $gst): OrderResult
    {
        try {
            $total = round($walletAmount + $gst, 2);
            $totalPaise = (int)round($total * 100);

            $api = new Api($this->keyId, $this->keySecret);
            $order = $api->order->create([
                'receipt'         => 'rcpt_' . $userId . '_' . time(),
                'amount'          => $totalPaise,
                'currency'        => 'INR',
                'payment_capture' => 1,
                'notes'           => [
                    'user_id'       => (string) $userId,
                    'wallet_amount' => number_format($walletAmount, 2, '.', ''),
                    'gst'           => number_format($gst, 2, '.', ''),
                    'total'         => number_format($total, 2, '.', ''),
                ],
            ]);

            return OrderResult::ok(
                orderId:      $order['id'],
                gatewayKey:   $this->keyId,
                amountPaise:  $totalPaise,
                walletAmount: $walletAmount,
                gst:          $gst,
                total:        $total,
                raw:          $order->toArray()
            );
        } catch (\Throwable $e) {
            return OrderResult::fail($e->getMessage());
        }
    }

    public function verifyPayment(string $paymentId, string $orderId, string $signature): bool
    {
        try {
            $api = new Api($this->keyId, $this->keySecret);
            $api->utility->verifyPaymentSignature([
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature'  => $signature,
            ]);
            return true;
        } catch (SignatureVerificationError $e) {
            return false;
        }
    }

    public function fetchOrder(string $orderId): array
    {
        $api = new Api($this->keyId, $this->keySecret);
        $order = $api->order->fetch($orderId);
        return $order ? $order->toArray() : [];
    }

    public function getName(): string
    {
        return 'razorpay';
    }
}
