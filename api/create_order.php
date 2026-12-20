<?php
session_start();
require_once "../config/db.php";
require_once "../vendor/autoload.php";

$config = require "../config/payment.php";

use App\Repositories\UserRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SystemLogRepository;
use App\Services\WalletService;
use App\Controllers\WalletController;

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "msg" => "Invalid request method"]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "msg" => "Login required"]);
    exit;
}

// ── Bootstrap ────────────────────────────────────────────────────────────────
$userRepo        = new UserRepository($conn);
$transactionRepo = new TransactionRepository($conn);
$settingsRepo    = new SettingsRepository($conn);
$sysLogRepo      = new SystemLogRepository($conn);

$walletService = new WalletService($conn, $userRepo, $transactionRepo, $settingsRepo, $sysLogRepo);
$controller    = new WalletController($walletService, $config);

// ── Parse input (JSON or form-data) ─────────────────────────────────────────
$rawInput = file_get_contents("php://input");
$input    = json_decode($rawInput, true);
if (!is_array($input)) {
    $input = $_POST;
}

// ── Delegate ─────────────────────────────────────────────────────────────────
$controller->handleCreateOrder((int)$_SESSION['user_id'], $input);
