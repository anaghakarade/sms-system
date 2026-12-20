<?php
/**
 * WalletService
 *
 * Handles wallet business logic: Razorpay order creation, payment verification,
 * admin balance adjustments. All DB mutations are atomic transactions.
 */

namespace App\Services;

use App\Repositories\UserRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SystemLogRepository;

class WalletService
{
    private UserRepository $users;
    private TransactionRepository $transactions;
    private SettingsRepository $settings;
    private SystemLogRepository $systemLog;
    private \mysqli $conn;

    public function __construct(
        \mysqli $conn,
        UserRepository $users,
        TransactionRepository $transactions,
        SettingsRepository $settings,
        SystemLogRepository $systemLog
    ) {
        $this->conn         = $conn;
        $this->users        = $users;
        $this->transactions = $transactions;
        $this->settings     = $settings;
        $this->systemLog    = $systemLog;
    }

    /**
     * Build and return the GST-inclusive Razorpay order payload.
     * Returns ['status' => 'success'|'error', ...data]
     */
    public function createOrder(int $userId, float $rawAmount, array $razorpayConfig): array
    {
        if ($rawAmount <= 0) {
            return ['status' => 'error', 'msg' => 'Invalid amount'];
        }

        $gstPercent = $this->settings->getGst();
        $gst        = round($rawAmount * ($gstPercent / 100), 2);
        $total      = round($rawAmount + $gst, 2);
        $totalPaise = (int) round($total * 100);

        try {
            require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
            $api   = new \Razorpay\Api\Api(
                $razorpayConfig['razorpay_key'],
                $razorpayConfig['razorpay_secret']
            );
            $order = $api->order->create([
                'receipt'         => 'rcpt_' . $userId . '_' . time(),
                'amount'          => $totalPaise,
                'currency'        => 'INR',
                'payment_capture' => 1,
                'notes'           => [
                    'user_id'       => (string) $userId,
                    'wallet_amount' => number_format($rawAmount, 2, '.', ''),
                    'gst'           => number_format($gst, 2, '.', ''),
                    'total'         => number_format($total, 2, '.', ''),
                ],
            ]);

            return [
                'status'        => 'success',
                'order_id'      => $order['id'],
                'key'           => $razorpayConfig['razorpay_key'],
                'amount'        => $totalPaise,
                'wallet_amount' => $rawAmount,
                'gst'           => $gst,
                'total'         => $total,
                'amount_inr'    => $total,
            ];
        } catch (\Exception $e) {
            return ['status' => 'error', 'msg' => $e->getMessage()];
        }
    }

    /**
     * Verify a Razorpay payment, prevent duplicates, and credit the user wallet atomically.
     * Returns ['status' => 'success'|'error', 'msg' => string, 'new_balance' => float|null]
     */
    public function verifyAndCredit(
        int $userId,
        string $paymentId,
        string $orderId,
        string $signature,
        array $razorpayConfig
    ): array {
        try {
            require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
            $api = new \Razorpay\Api\Api(
                $razorpayConfig['razorpay_key'],
                $razorpayConfig['razorpay_secret']
            );

            // Step 1 — Verify signature
            try {
                $api->utility->verifyPaymentSignature([
                    'razorpay_order_id'   => $orderId,
                    'razorpay_payment_id' => $paymentId,
                    'razorpay_signature'  => $signature,
                ]);
            } catch (\Razorpay\Api\Errors\SignatureVerificationError $e) {
                $msg = "Sig mismatch | user=$userId | order=$orderId | payment=$paymentId";
                $this->systemLog->log('payment_fraud', $msg);
                return ['status' => 'error', 'msg' => 'Payment verification failed'];
            }

            // Step 2 — Fetch and validate order notes
            $order = $api->order->fetch($orderId);
            $notes = $order['notes'] ?? [];

            if ((string)($notes['user_id'] ?? '') !== (string)$userId) {
                throw new \Exception('Payment order does not belong to this user');
            }

            $amount        = round((float)($notes['wallet_amount'] ?? 0), 2);
            $gst           = round((float)($notes['gst']           ?? ($amount * 0.18)), 2);
            $total         = round((float)($notes['total']         ?? ($amount + $gst)), 2);
            $expectedPaise = (int) round($total * 100);

            if ($amount <= 0 || (int)$order['amount'] !== $expectedPaise) {
                throw new \Exception('Payment order amount mismatch');
            }

            // Step 3 — Duplicate payment guard
            if ($this->transactions->referenceExists($paymentId)) {
                return ['status' => 'error', 'msg' => 'Payment already processed'];
            }

            // Step 4 — Atomic wallet credit
            $this->conn->begin_transaction();

            $credited = $this->users->creditBalance($userId, $amount);
            if (!$credited) {
                throw new \Exception('Failed to credit wallet');
            }

            $this->transactions->create($userId, $amount, $gst, $total, 'recharge', $paymentId);
            $this->systemLog->log(
                'payment_success',
                "Wallet +₹{$amount} for user #{$userId} | Razorpay: {$paymentId}"
            );

            $this->conn->commit();

            $newBalance = $this->users->getBalance($userId);

            return [
                'status'      => 'success',
                'success'     => true,
                'msg'         => '₹' . number_format($amount, 2) . ' added to your wallet!',
                'message'     => '₹' . number_format($amount, 2) . ' added to your wallet!',
                'new_balance' => round($newBalance, 2),
            ];
        } catch (\Exception $e) {
            $this->conn->rollback();
            return ['status' => 'error', 'msg' => $e->getMessage()];
        }
    }

    /**
     * Admin: credit or debit a user's balance.
     * Returns ['success' => bool, 'message' => string]
     */
    public function adminAdjustBalance(
        int $adminId,
        int $targetUserId,
        string $type,
        float $amount,
        string $note = ''
    ): array {
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Amount must be greater than zero.'];
        }

        $user = $this->users->findById($targetUserId);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found.'];
        }

        $this->conn->begin_transaction();

        try {
            if ($type === 'credit') {
                $this->users->creditBalance($targetUserId, $amount);
                $txType = 'admin_credit';
            } elseif ($type === 'debit') {
                $this->users->debitBalance($targetUserId, $amount);
                $txType = 'admin_debit';
            } else {
                throw new \Exception('Invalid adjustment type.');
            }

            $this->transactions->create($targetUserId, $amount, 0.0, $amount, $txType);
            $this->systemLog->log(
                'admin_balance_adjust',
                "Admin #{$adminId} {$type}ed ₹{$amount} for user #{$targetUserId}." .
                ($note ? " Note: {$note}" : '')
            );

            $this->conn->commit();
            return ['success' => true, 'message' => "Successfully {$type}ed ₹{$amount} for the user."];
        } catch (\Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Operation failed: ' . $e->getMessage()];
        }
    }
}
