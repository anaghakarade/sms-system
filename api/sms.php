<?php
session_start();
require_once "../config/db.php";

header("Content-Type: application/json");

// ── Auth guard ──────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Login required"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

// ── Bootstrap the service stack ─────────────────────────────────────────────
use App\Repositories\UserRepository;
use App\Repositories\SmsRepository;
use App\Repositories\PricingRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SystemLogRepository;
use App\Services\SmsService;
use App\Controllers\SmsController;

$userRepo        = new UserRepository($conn);
$smsRepo         = new SmsRepository($conn);
$pricingRepo     = new PricingRepository($conn);
$transactionRepo = new TransactionRepository($conn);
$sysLogRepo      = new SystemLogRepository($conn);

$smsService = new SmsService($conn, $userRepo, $smsRepo, $pricingRepo, $transactionRepo, $sysLogRepo);
$controller = new SmsController($smsService);

// ── Delegate ────────────────────────────────────────────────────────────────
$controller->handleSend((int)$_SESSION['user_id'], $_POST);
