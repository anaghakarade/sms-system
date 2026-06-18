<?php

session_start();

require_once "../config/db.php";
require_once "../vendor/autoload.php";

$config = require "../config/payment.php";

use Razorpay\Api\Api;

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "msg" => "Invalid request method"]);
    exit;
}

if (empty($config['razorpay_key']) || empty($config['razorpay_secret'])) {
    echo json_encode(["status" => "error", "msg" => "Razorpay keys are not configured"]);
    exit;
}

// READ INPUT PROPERLY (supports JSON)
$rawInput = file_get_contents("php://input");
$input = json_decode($rawInput, true);

// fallback for form-data / URL-encoded requests
if (!is_array($input)) {
    $input = $_POST;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "msg" => "Login required"]);
    exit;
}

$csrf = (string)($input['csrf'] ?? '');
if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $csrf)) {
    echo json_encode(["status" => "error", "msg" => "Invalid CSRF token"]);
    exit;
}

$amount = round((float)($input['amount'] ?? 0), 2);

if ($amount <= 0) {
    echo json_encode(["status" => "error", "msg" => "Invalid amount"]);
    exit;
}

$gst = round($amount * 0.18, 2);
$total = round($amount + $gst, 2);
$totalPaise = (int) round($total * 100);

try {
    $api = new Api($config['razorpay_key'], $config['razorpay_secret']);

    $order = $api->order->create([
        'receipt'         => 'rcpt_' . $_SESSION['user_id'] . '_' . time(),
        'amount'          => $totalPaise,
        'currency'        => 'INR',
        'payment_capture' => 1,
        'notes'           => [
            'user_id'       => (string) $_SESSION['user_id'],
            'wallet_amount' => number_format($amount, 2, '.', ''),
            'gst'           => number_format($gst, 2, '.', ''),
            'total'         => number_format($total, 2, '.', ''),
        ],
    ]);

    echo json_encode([
        "status" => "success",
        "order_id" => $order['id'],
        "key" => $config['razorpay_key'],
        "amount" => $totalPaise,
        "wallet_amount" => $amount,
        "gst" => $gst,
        "total" => $total,
        "amount_inr" => $total
    ]);

} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "msg" => $e->getMessage()
    ]);
}
