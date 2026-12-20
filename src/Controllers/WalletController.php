<?php
/**
 * WalletController
 *
 * Thin HTTP adapter for wallet endpoints (order creation and payment verification).
 * Reads JSON or POST data → delegates to WalletService → emits JSON.
 */

namespace App\Controllers;

use App\Services\WalletService;

class WalletController
{
    private WalletService $walletService;
    private array $razorpayConfig;

    public function __construct(WalletService $walletService, array $razorpayConfig)
    {
        $this->walletService  = $walletService;
        $this->razorpayConfig = $razorpayConfig;
    }

    /**
     * Handle POST to create a Razorpay order.
     * Accepts JSON body or form data. Emits JSON.
     */
    public function handleCreateOrder(int $userId, array $input): void
    {
        header('Content-Type: application/json');

        if (empty($this->razorpayConfig['razorpay_key']) || empty($this->razorpayConfig['razorpay_secret'])) {
            echo json_encode(['status' => 'error', 'msg' => 'Razorpay keys are not configured']);
            exit;
        }

        // CSRF
        $csrf = (string)($input['csrf'] ?? '');
        if (!validate_csrf($csrf)) {
            echo json_encode(['status' => 'error', 'msg' => 'Invalid CSRF token']);
            exit;
        }

        $amount = round((float)($input['amount'] ?? 0), 2);
        $result = $this->walletService->createOrder($userId, $amount, $this->razorpayConfig);

        echo json_encode($result);
        exit;
    }

    /**
     * Handle POST to verify a Razorpay payment and credit the wallet.
     * Reads from $_POST. Emits JSON.
     */
    public function handleVerifyPayment(int $userId, array $post): void
    {
        header('Content-Type: application/json');

        if (empty($this->razorpayConfig['razorpay_key']) || empty($this->razorpayConfig['razorpay_secret'])) {
            echo json_encode(['status' => 'error', 'msg' => 'Razorpay keys are not configured']);
            exit;
        }

        // CSRF
        $csrf = (string)($post['csrf'] ?? '');
        if (!validate_csrf($csrf)) {
            echo json_encode(['status' => 'error', 'msg' => 'Invalid CSRF token']);
            exit;
        }
        regenerate_csrf();

        $paymentId = trim($post['payment_id'] ?? '');
        $orderId   = trim($post['order_id']   ?? '');
        $signature = trim($post['signature']  ?? '');

        if (!$paymentId || !$orderId || !$signature) {
            echo json_encode(['status' => 'error', 'msg' => 'Missing payment parameters']);
            exit;
        }

        $result = $this->walletService->verifyAndCredit(
            $userId,
            $paymentId,
            $orderId,
            $signature,
            $this->razorpayConfig
        );

        echo json_encode($result);
        exit;
    }
}
