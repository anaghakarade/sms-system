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

// 2Factor API Key
$apiKey = "88527789-0014-11f1-a6b2-0200cd936042"; // 🔴 Replace after regenerating

/* ===============================
   FETCH PENDING / RETRYABLE JOBS
   (limit 50 per run to avoid timeout)
================================= */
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

$processed = 0;
$succeeded = 0;
$failed    = 0;

while ($row = $result->fetch_assoc()) {
    // Mark as processing immediately (prevents duplicate workers grabbing same row)
    $conn->query("UPDATE sms_queue SET status='processing' WHERE id=" . (int)$row['id']);

    $phone   = $row['phone'];
    $message = $row['message'];
    $user_id = $row['user_id'];

    /* ===============================
       SEND VIA 2FACTOR API
    ================================= */
    $url = "https://2factor.in/API/V1/$apiKey/SMS/$phone/AUTOGEN/OTP1";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response  = curl_exec($ch);
    $curl_err  = curl_errno($ch);

    $success = false;
    if (!$curl_err) {
        $apiResult = json_decode($response, true);
        if (isset($apiResult['Status']) && $apiResult['Status'] === "Success") {
            $success = true;
        }
    }

    /* ===============================
       UPDATE QUEUE & LOG
    ================================= */
    if ($success) {
        $conn->query("UPDATE sms_queue SET status='sent' WHERE id=" . (int)$row['id']);

        // Insert into sms_logs
        $stmt_log = $conn->prepare("INSERT INTO sms_logs (user_id, phone, message, status) VALUES (?, ?, ?, 'delivered')");
        $stmt_log->bind_param("iss", $user_id, $phone, $message);
        $stmt_log->execute();

        $succeeded++;
        echo "[" . date("Y-m-d H:i:s") . "] ✅ Sent to $phone\n";

    } else {
        $new_retry = $row['retry_count'] + 1;
        $new_status = ($new_retry >= 3) ? 'failed' : 'failed'; // stays 'failed'; will retry if <3

        $conn->query("UPDATE sms_queue SET status='$new_status', retry_count=$new_retry WHERE id=" . (int)$row['id']);

        // Insert into sms_logs
        $stmt_log = $conn->prepare("INSERT INTO sms_logs (user_id, phone, message, status) VALUES (?, ?, ?, 'failed')");
        $stmt_log->bind_param("iss", $user_id, $phone, $message);
        $stmt_log->execute();

        $failed++;
        echo "[" . date("Y-m-d H:i:s") . "] ❌ Failed to send to $phone (retry #{$new_retry})\n";
    }

    $processed++;
}

/* ===============================
   SYSTEM LOG SUMMARY
================================= */
$summary = "Worker run: $processed processed, $succeeded sent, $failed failed.";
$stmt_sys = $conn->prepare("INSERT INTO system_logs (type, message) VALUES ('worker_run', ?)");
$stmt_sys->bind_param("s", $summary);
$stmt_sys->execute();

echo "[" . date("Y-m-d H:i:s") . "] Done. $summary\n";
