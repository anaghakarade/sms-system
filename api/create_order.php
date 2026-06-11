<?php
require_once "../config/db.php";
require_once "../vendor/autoload.php";

$config = require "../config/payment.php";

use Razorpay\Api\Api;

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "msg" => "Login required"]);
    exit;
}

$amount = intval($_POST['amount'] ?? 0);

if ($amount <= 0) {
    echo json_encode(["status" => "error", "msg" => "Invalid amount"]);
    exit;
}

try {
    $api = new Api($config['razorpay_key'], $config['razorpay_secret']);

    $order = $api->order->create([
        'receipt'         => 'rcpt_' . $_SESSION['user_id'] . '_' . time(),
        'amount'          => $amount * 100,   // paise
        'currency'        => 'INR',
        'payment_capture' => 1,
    ]);

    echo json_encode([
        "status"   => "success",
        "order_id" => $order['id'],
        "key"      => $config['razorpay_key'],
        "amount"   => $amount * 100,   // paise — pass directly to Razorpay checkout options
        "amount_inr" => $amount,       // rupees — for display only
    ]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "msg" => $e->getMessage()]);
}
