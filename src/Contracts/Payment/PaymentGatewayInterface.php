<?php

declare(strict_types=1);

namespace App\Contracts\Payment;

/**
 * Payment Gateway abstraction.
 *
 * WHY: WalletService should NEVER know whether we're using Razorpay, Stripe,
 * Cashfree, or PhonePe. Swapping gateways is a config change, not a code change.
 *
 * DESIGN PRINCIPLE: Dependency Inversion — WalletService depends on THIS interface,
 * not on a concrete Razorpay SDK class.
 *
 * To add a new gateway:
 *   1. Create src/Infrastructure/Payment/StripeGateway.php implementing this interface.
 *   2. Register it in PaymentGatewayManager.
 *   3. Set 'payment' => 'stripe' in config/services.php.
 */
interface PaymentGatewayInterface
{
    /**
     * Create a payment order at the gateway for the specified amounts.
     *
     * @param  int         $userId        The wallet owner's user ID.
     * @param  float       $walletAmount  Net amount to credit to wallet (before GST).
     * @param  float       $gst           GST amount.
     * @return OrderResult                Immutable order result.
     */
    public function createOrder(int $userId, float $walletAmount, float $gst): OrderResult;

    /**
     * Verify a payment signature / confirmation from the gateway callback.
     *
     * @param  string $paymentId  Gateway-issued payment ID.
     * @param  string $orderId    Order ID created by createOrder().
     * @param  string $signature  Signature/token from the gateway callback.
     * @return bool               True if payment is authentic and should be credited.
     */
    public function verifyPayment(string $paymentId, string $orderId, string $signature): bool;

    /**
     * Fetch order metadata (amounts, notes) from the gateway.
     *
     * @param  string $orderId  Order ID to look up.
     * @return array            Raw order data from the gateway.
     */
    public function fetchOrder(string $orderId): array;

    /**
     * Unique slug for this gateway, e.g. 'razorpay', 'stripe'.
     */
    public function getName(): string;
}
