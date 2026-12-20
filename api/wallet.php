<?php
session_start();
require_once "../config/db.php";

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Login required"]);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Get user balance
$stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$balance = (float)$user['balance'];

// Get current pricing slab cost per SMS
$stmt_slab = $conn->prepare("SELECT sms_cost FROM pricing_slabs WHERE ? >= min_amount ORDER BY min_amount DESC LIMIT 1");
$stmt_slab->bind_param("d", $balance);
$stmt_slab->execute();
$slab = $stmt_slab->get_result()->fetch_assoc();

$sms_cost = $slab ? (float)$slab['sms_cost'] : 1.00; // default 1 INR per SMS

// Get transaction summaries
$stmt_tx = $conn->prepare("SELECT COUNT(*) as total_tx, SUM(CASE WHEN transaction_type = 'recharge' THEN total ELSE 0 END) as total_recharged, SUM(CASE WHEN transaction_type = 'usage' THEN total ELSE 0 END) as total_spent FROM transactions WHERE user_id = ?");
$stmt_tx->bind_param("i", $user_id);
$stmt_tx->execute();
$tx_stats = $stmt_tx->get_result()->fetch_assoc();

echo json_encode([
    "status" => "success",
    "data" => [
        "user_id" => $user_id,
        "balance" => $balance,
        "sms_cost" => $sms_cost,
        "estimated_sms_remaining" => $sms_cost > 0 ? floor($balance / $sms_cost) : 0,
        "total_transactions" => (int)($tx_stats['total_tx'] ?? 0),
        "total_recharged" => (float)($tx_stats['total_recharged'] ?? 0.0),
        "total_spent" => (float)($tx_stats['total_spent'] ?? 0.0)
    ]
]);
