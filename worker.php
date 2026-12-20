<?php
/**
 * SMS Queue Worker
 * -------------------------------------------------
 * Processes pending & retryable messages from sms_queue.
 * Run via Windows Task Scheduler every minute:
 *   c:\xampp\php\php.exe c:\xampp\htdocs\sms-system\worker.php
 * Or run manually from CLI:
 *   c:\xampp\php\php.exe worker.php
 * -------------------------------------------------
 */

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/vendor/autoload.php";

use App\Repositories\UserRepository;
use App\Repositories\SmsRepository;
use App\Repositories\PricingRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SystemLogRepository;
use App\Services\SmsService;

// ── Load environment ──────────────────────────────────────────────────────────
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();
$apiKey = $_ENV['TWOFACTOR_API_KEY'] ?? '';

// ── Stuck-job cleanup (reset to pending if stuck > 10 min) ───────────────────
$conn->query(
    "UPDATE sms_queue SET status='pending'
     WHERE status='processing' AND created_at < NOW() - INTERVAL 10 MINUTE"
);

// ── Fetch pending + retryable jobs (max 50 per run) ──────────────────────────
$result = $conn->query("
    SELECT * FROM sms_queue
    WHERE status = 'pending'
       OR (status = 'failed' AND retry_count < 3)
    ORDER BY created_at ASC
    LIMIT 50
");

if ($result->num_rows === 0) {
    echo "[" . date("Y-m-d H:i:s") . "] No pending messages.\n";
    exit;
}

// ── Bootstrap SmsService ─────────────────────────────────────────────────────
$userRepo        = new UserRepository($conn);
$smsRepo         = new SmsRepository($conn);
$pricingRepo     = new PricingRepository($conn);
$transactionRepo = new TransactionRepository($conn);
$sysLogRepo      = new SystemLogRepository($conn);

$smsService = new SmsService($conn, $userRepo, $smsRepo, $pricingRepo, $transactionRepo, $sysLogRepo);

// ── Process each job ─────────────────────────────────────────────────────────
$processed = 0;
$succeeded = 0;
$failed    = 0;

while ($row = $result->fetch_assoc()) {
    // Mark as processing immediately (prevents duplicate workers grabbing same row)
    $conn->query("UPDATE sms_queue SET status='processing' WHERE id=" . (int)$row['id']);

    $phone   = $row['phone'];
    $message = $row['message'];
    $userId  = (int)$row['user_id'];

    // ── Send via 2Factor API (cURL with retry awareness) ─────────────────────
    $url = "https://2factor.in/API/V1/{$apiKey}/SMS/{$phone}/AUTOGEN/OTP1";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $curlErr  = curl_errno($ch);
    curl_close($ch);

    $success = false;
    if (!$curlErr) {
        $apiResult = json_decode($response, true);
        if (isset($apiResult['Status']) && $apiResult['Status'] === "Success") {
            $success = true;
        }
    }

    // ── Update queue & log ────────────────────────────────────────────────────
    if ($success) {
        $smsRepo->markSent((int)$row['id']);

        // Log to sms_logs
        $stmt_log = $conn->prepare(
            "INSERT INTO sms_logs (user_id, phone, message, status) VALUES (?, ?, ?, 'delivered')"
        );
        $stmt_log->bind_param("iss", $userId, $phone, $message);
        $stmt_log->execute();

        $succeeded++;
        echo "[" . date("Y-m-d H:i:s") . "] ✅ Sent to {$phone}\n";
    } else {
        $newRetry  = (int)$row['retry_count'] + 1;

        // Update retry count directly (SmsRepository markFailed resets status only)
        $conn->query(
            "UPDATE sms_queue SET status='failed', retry_count={$newRetry} WHERE id=" . (int)$row['id']
        );

        // Log to sms_logs
        $stmt_log = $conn->prepare(
            "INSERT INTO sms_logs (user_id, phone, message, status) VALUES (?, ?, ?, 'failed')"
        );
        $stmt_log->bind_param("iss", $userId, $phone, $message);
        $stmt_log->execute();

        $failed++;
        echo "[" . date("Y-m-d H:i:s") . "] ❌ Failed to send to {$phone} (retry #{$newRetry})\n";
    }

    $processed++;
}

// ── Summary log ──────────────────────────────────────────────────────────────
$summary = "Worker run: {$processed} processed, {$succeeded} sent, {$failed} failed.";
$sysLogRepo->log('worker_run', $summary);

echo "[" . date("Y-m-d H:i:s") . "] Done. {$summary}\n";
