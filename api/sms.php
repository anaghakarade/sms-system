<?php
session_start();
require_once "../config/db.php";

header("Content-Type: application/json");

/* ===============================
   AUTH CHECK
================================= */
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Login required"]);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

/* ===============================
   CSRF VALIDATION
================================= */
$csrf_token = $_POST['csrf'] ?? '';
if (empty($_SESSION['csrf']) || $csrf_token !== $_SESSION['csrf']) {
    echo json_encode(["status" => "error", "message" => "Invalid CSRF token"]);
    exit;
}
// Rotate token after use
$_SESSION['csrf'] = bin2hex(random_bytes(32));

/* ===============================
   RATE LIMITING (10 req / min)
================================= */
$stmt_rate = $conn->prepare("SELECT COUNT(*) as total FROM rate_limits WHERE user_id = ? AND request_time > NOW() - INTERVAL 1 MINUTE");
$stmt_rate->bind_param("i", $user_id);
$stmt_rate->execute();
$rate = $stmt_rate->get_result()->fetch_assoc();

if ($rate['total'] >= 10) {
    echo json_encode(["status" => "error", "message" => "Rate limit exceeded. Max 10 requests per minute."]);
    exit;
}

// Log this request
$stmt_rate_log = $conn->prepare("INSERT INTO rate_limits (user_id) VALUES (?)");
$stmt_rate_log->bind_param("i", $user_id);
$stmt_rate_log->execute();

/* ===============================
   INPUT VALIDATION
================================= */
$phoneRaw  = $_POST['phone']   ?? '';
$messageText = trim($_POST['message'] ?? 'OTP message sent');

$phones = array_map('trim', explode(',', $phoneRaw));
$validPhones = [];
foreach ($phones as $phone) {
    if (preg_match('/^[0-9]{10}$/', $phone)) {
        $validPhones[] = $phone;
    }
}

if (empty($validPhones)) {
    echo json_encode(["status" => "error", "message" => "Valid 10-digit phone number(s) required"]);
    exit;
}

/* ===============================
   2FACTOR API KEY
================================= */
$apiKey = "88527789-0014-11f1-a6b2-0200cd936042"; // 🔴 Replace after regenerating

/* ===============================
   PRICING SLAB LOOKUP
================================= */
$stmt_init = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$stmt_init->bind_param("i", $user_id);
$stmt_init->execute();
$user_init = $stmt_init->get_result()->fetch_assoc();

if (!$user_init) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$stmt_slab = $conn->prepare("SELECT sms_cost FROM pricing_slabs WHERE ? >= min_amount ORDER BY min_amount DESC LIMIT 1");
$stmt_slab->bind_param("d", $user_init['balance']);
$stmt_slab->execute();
$slab = $stmt_slab->get_result()->fetch_assoc();

$cost_per_sms       = $slab ? (float)$slab['sms_cost'] : 1.00;
$total_cost         = $cost_per_sms * count($validPhones);

/* ===============================
   DB TRANSACTION — ATOMIC
================================= */
$conn->begin_transaction();

try {
    /* 1. Lock user row & re-verify balance */
    $stmt = $conn->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $userLocked = $stmt->get_result()->fetch_assoc();

    if ($userLocked['balance'] < $total_cost) {
        throw new Exception(
            "Insufficient balance for " . count($validPhones) .
            " message(s). Required: ₹" . number_format($total_cost, 2)
        );
    }

    /* 2. Concurrency-safe balance deduction */
    $stmt_bal = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
    $stmt_bal->bind_param("did", $total_cost, $user_id, $total_cost);
    $stmt_bal->execute();

    if ($stmt_bal->affected_rows === 0) {
        throw new Exception("Balance deduction failed — possible race condition.");
    }

    /* 3. Log transaction */
    $gst = 0;
    $stmt_tx = $conn->prepare("INSERT INTO transactions (user_id, amount, gst, total, transaction_type) VALUES (?, ?, ?, ?, 'usage')");
    $stmt_tx->bind_param("iddd", $user_id, $total_cost, $gst, $total_cost);
    $stmt_tx->execute();

    /* 4. Push each number to sms_queue */
    $stmt_q = $conn->prepare("INSERT INTO sms_queue (user_id, phone, message) VALUES (?, ?, ?)");
    foreach ($validPhones as $phone) {
        $stmt_q->bind_param("iss", $user_id, $phone, $messageText);
        $stmt_q->execute();
    }

    /* 5. System log */
    $log_msg = "User #$user_id queued " . count($validPhones) . " SMS message(s). Cost: ₹$total_cost";
    $stmt_syslog = $conn->prepare("INSERT INTO system_logs (type, message) VALUES ('sms_dispatch', ?)");
    $stmt_syslog->bind_param("s", $log_msg);
    $stmt_syslog->execute();

    $conn->commit();

    // Fetch updated balance for live topbar refresh on the frontend
    $stmt_newbal = $conn->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt_newbal->bind_param("i", $user_id);
    $stmt_newbal->execute();
    $new_balance = $stmt_newbal->get_result()->fetch_assoc()['balance'] ?? 0;

    echo json_encode([
        "status"      => "success",
        "message"     => count($validPhones) . " message(s) queued successfully! They will be delivered shortly.",
        "new_balance" => round((float)$new_balance, 2),
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
