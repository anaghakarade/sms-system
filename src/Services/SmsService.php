<?php
/**
 * SmsService
 *
 * Handles the core SMS dispatching business logic:
 * rate-limiting, pricing slab resolution, atomic balance deduction,
 * queue insertion, and external API dispatch (2Factor).
 */

namespace App\Services;

use App\Repositories\UserRepository;
use App\Repositories\SmsRepository;
use App\Repositories\PricingRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SystemLogRepository;

class SmsService
{
    private \mysqli $conn;
    private UserRepository $users;
    private SmsRepository $sms;
    private PricingRepository $pricing;
    private TransactionRepository $transactions;
    private SystemLogRepository $systemLog;

    public function __construct(
        \mysqli $conn,
        UserRepository $users,
        SmsRepository $sms,
        PricingRepository $pricing,
        TransactionRepository $transactions,
        SystemLogRepository $systemLog
    ) {
        $this->conn         = $conn;
        $this->users        = $users;
        $this->sms          = $sms;
        $this->pricing      = $pricing;
        $this->transactions = $transactions;
        $this->systemLog    = $systemLog;
    }

    /**
     * Validate, price, deduct wallet, and enqueue SMS messages atomically.
     * Enforces the 10 req/min rate limit.
     *
     * Returns ['status' => 'success'|'error', 'message' => string, 'new_balance' => float|null]
     */
    public function dispatch(int $userId, array $phones, string $messageText): array
    {
        // 1. Rate limit check (10 req / min) via direct query (raw, no extra repo)
        $stmtRate = $this->conn->prepare(
            "SELECT COUNT(*) as total FROM rate_limits
             WHERE user_id = ? AND request_time > NOW() - INTERVAL 1 MINUTE"
        );
        $stmtRate->bind_param("i", $userId);
        $stmtRate->execute();
        $rate = $stmtRate->get_result()->fetch_assoc();

        if ((int)$rate['total'] >= 10) {
            return [
                'status'  => 'error',
                'message' => 'Rate limit exceeded. Max 10 requests per minute.',
            ];
        }

        // Log this request to rate_limits
        $stmtLog = $this->conn->prepare("INSERT INTO rate_limits (user_id) VALUES (?)");
        $stmtLog->bind_param("i", $userId);
        $stmtLog->execute();

        // 2. Validate phone numbers (10-digit only)
        $validPhones = [];
        foreach ($phones as $phone) {
            $phone = trim($phone);
            if (preg_match('/^[0-9]{10}$/', $phone)) {
                $validPhones[] = $phone;
            }
        }

        if (empty($validPhones)) {
            return ['status' => 'error', 'message' => 'Valid 10-digit phone number(s) required.'];
        }

        // 3. Resolve pricing slab
        $userBalance = $this->users->getBalance($userId);
        $slab        = $this->pricing->findSlabForBalance($userBalance);
        $costPerSms  = $slab ? (float)$slab['sms_cost'] : 1.00;
        $totalCost   = $costPerSms * count($validPhones);

        // 4. Atomic dispatch: lock, deduct, log, enqueue
        $this->conn->begin_transaction();

        try {
            $lockedBalance = $this->users->getBalanceForUpdate($userId);
            if ($lockedBalance === null) {
                throw new \Exception('User not found.');
            }

            if ($lockedBalance < $totalCost) {
                throw new \Exception(
                    'Insufficient balance for ' . count($validPhones) .
                    ' message(s). Required: ₹' . number_format($totalCost, 2)
                );
            }

            $deducted = $this->users->deductBalance($userId, $totalCost);
            if (!$deducted) {
                throw new \Exception('Balance deduction failed — possible race condition.');
            }

            $this->transactions->create($userId, $totalCost, 0.0, $totalCost, 'usage');

            foreach ($validPhones as $phone) {
                $this->sms->enqueue($userId, $phone, $messageText);
            }

            $logMsg = "User #{$userId} queued " . count($validPhones) . " SMS message(s). Cost: ₹{$totalCost}";
            $this->systemLog->log('sms_dispatch', $logMsg);

            $this->conn->commit();

            $newBalance = $this->users->getBalance($userId);

            return [
                'status'      => 'success',
                'message'     => count($validPhones) . ' message(s) queued successfully! They will be delivered shortly.',
                'new_balance' => round($newBalance, 2),
            ];
        } catch (\Exception $e) {
            $this->conn->rollback();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Process pending SMS queue jobs — used by worker.php.
     * Returns count of processed jobs.
     */
    public function processQueue(string $apiKey, int $batchSize = 10): int
    {
        $jobs = $this->sms->pendingJobs($batchSize);
        $sent = 0;

        foreach ($jobs as $job) {
            $success = $this->callTwoFactorApi($apiKey, $job['phone'], $job['message']);

            if ($success) {
                $this->sms->markSent($job['id']);
                $sent++;
            } else {
                $this->sms->markFailed($job['id']);
            }
        }

        return $sent;
    }

    /**
     * Make the actual HTTP call to the 2Factor OTP API.
     */
    private function callTwoFactorApi(string $apiKey, string $phone, string $message): bool
    {
        $url = "https://2factor.in/API/V1/{$apiKey}/SMS/{$phone}/" . urlencode($message);

        $ctx = stream_context_create([
            'http' => ['timeout' => 10, 'ignore_errors' => true],
        ]);

        $response = @file_get_contents($url, false, $ctx);
        if ($response === false) {
            return false;
        }

        $data = json_decode($response, true);
        return isset($data['Status']) && $data['Status'] === 'Success';
    }
}
