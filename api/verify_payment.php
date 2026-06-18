<?php
require_once "../config/db.php";
require_once "../vendor/autoload.php";

$config = require "../config/payment.php";

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "msg" => "Invalid request method"]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "msg" => "Login required"]);
    exit;
}

if (empty($config['razorpay_key']) || empty($config['razorpay_secret'])) {
    echo json_encode(["status" => "error", "msg" => "Razorpay keys are not configured"]);
    exit;
}

$user_id    = (int) $_SESSION['user_id'];
$payment_id = trim($_POST['payment_id'] ?? '');
$order_id   = trim($_POST['order_id']   ?? '');
$signature  = trim($_POST['signature']  ?? '');
$csrf       = (string)($_POST['csrf'] ?? '');

if (!$payment_id || !$order_id || !$signature) {
    echo json_encode(["status" => "error", "msg" => "Missing payment parameters"]);
    exit;
}

if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $csrf)) {
    echo json_encode(["status" => "error", "msg" => "Invalid CSRF token"]);
    exit;
}

/* ===============================
   STEP 1 — VERIFY SIGNATURE
================================= */
$api = new Api($config['razorpay_key'], $config['razorpay_secret']);

try {
    $api->utility->verifyPaymentSignature([
        'razorpay_order_id'   => $order_id,
        'razorpay_payment_id' => $payment_id,
        'razorpay_signature'  => $signature,
    ]);
} catch (SignatureVerificationError $e) {
    // Log fraud attempt
    $msg = "Sig mismatch | user=$user_id | order=$order_id | payment=$payment_id";
    $s = $conn->prepare("INSERT INTO system_logs (type, message) VALUES ('payment_fraud', ?)");
    $s->bind_param("s", $msg);
    $s->execute();

    echo json_encode(["status" => "error", "msg" => "Payment verification failed"]);
    exit;
}

/* ===============================
   STEP 2 — VERIFY ORDER AMOUNT
================================= */
try {
    $order = $api->order->fetch($order_id);
    $notes = $order['notes'] ?? [];

    if ((string)($notes['user_id'] ?? '') !== (string)$user_id) {
        throw new Exception("Payment order does not belong to this user");
    }

    $amount = round((float)($notes['wallet_amount'] ?? 0), 2);
    $gst = round((float)($notes['gst'] ?? ($amount * 0.18)), 2);
    $total = round((float)($notes['total'] ?? ($amount + $gst)), 2);
    $expectedPaise = (int) round($total * 100);

    if ($amount <= 0 || (int)$order['amount'] !== $expectedPaise) {
        throw new Exception("Payment order amount mismatch");
    }
} catch (Exception $e) {
    echo json_encode(["status" => "error", "msg" => $e->getMessage()]);
    exit;
}

/* ===============================
   STEP 3 — DUPLICATE CHECK
================================= */
$stmt_dup = $conn->prepare("SELECT id FROM transactions WHERE reference_id = ?");
$stmt_dup->bind_param("s", $payment_id);
$stmt_dup->execute();
if ($stmt_dup->get_result()->num_rows > 0) {
    echo json_encode(["status" => "error", "msg" => "Payment already processed"]);
    exit;
}

/* ===============================
   STEP 4 — ATOMIC WALLET CREDIT
================================= */
$conn->begin_transaction();

try {
    // Credit balance
    $stmt = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        throw new Exception("Failed to credit wallet");
    }

    // Insert transaction with reference_id
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, amount, gst, total, transaction_type, reference_id) VALUES (?, ?, ?, ?, 'recharge', ?)");
    $stmt->bind_param("iddds", $user_id, $amount, $gst, $total, $payment_id);
    $stmt->execute();

    // System log
    $log = "Wallet +₹$amount for user #$user_id | Razorpay: $payment_id";
    $stmt = $conn->prepare("INSERT INTO system_logs (type, message) VALUES ('payment_success', ?)");
    $stmt->bind_param("s", $log);
    $stmt->execute();

    $conn->commit();

    // Fetch updated balance to power live frontend refresh
    $stmt_bal = $conn->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt_bal->bind_param("i", $user_id);
    $stmt_bal->execute();
    $new_balance = $stmt_bal->get_result()->fetch_assoc()['balance'];

    echo json_encode([
        "status"      => "success",
        "success"     => true,                          // for frontend live-update check
        "msg"         => "₹" . number_format($amount, 2) . " added to your wallet!",
        "message"     => "₹" . number_format($amount, 2) . " added to your wallet!",
        "new_balance" => round($new_balance, 2),        // for balance card / topbar refresh
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "msg" => $e->getMessage()]);
}
