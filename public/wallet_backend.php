<?php
session_start();
require_once "../config/db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized access."]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit;
}

$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

if (!$amount || $amount < 1) {
    echo json_encode(["success" => false, "message" => "Amount must be at least ₹1."]);
    exit;
}

// TODO: Replace this simulated flow with Razorpay checkout once keys are configured.
//       Steps:
//       1. Call api/create_order.php → get order_id + key
//       2. Open Razorpay checkout modal on the frontend
//       3. On success, POST payment_id / order_id / signature to api/verify_payment.php
//       verify_payment.php already handles atomic credit + duplicate-payment guard.

$gst   = round($amount * 0.18, 2);
$total = round($amount + $gst, 2);
$transaction_type = 'recharge';

// ── ATOMIC: credit balance + log transaction in one DB transaction ──────────
$conn->begin_transaction();

try {
    // 1. Credit wallet
    $stmt = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        throw new Exception("User not found.");
    }

    // 2. Log recharge transaction
    $stmt_tx = $conn->prepare(
        "INSERT INTO transactions (user_id, amount, gst, total, transaction_type) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt_tx->bind_param("iddds", $user_id, $amount, $gst, $total, $transaction_type);
    $stmt_tx->execute();

    // 3. Fetch updated balance to return to frontend
    $stmt_bal = $conn->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt_bal->bind_param("i", $user_id);
    $stmt_bal->execute();
    $new_balance = $stmt_bal->get_result()->fetch_assoc()['balance'];

    $conn->commit();

    echo json_encode([
        "success"     => true,
        "message"     => "₹" . number_format($amount, 2) . " added to your wallet!",
        "new_balance" => round($new_balance, 2),
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
