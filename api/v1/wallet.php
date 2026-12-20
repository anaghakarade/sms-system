<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Repositories\UserRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SystemLogRepository;
use App\Services\WalletService;
use App\Controllers\WalletController;
use App\Gateway\ApiGateway;
use App\Gateway\Middleware\RequestLogMiddleware;
use App\Gateway\Middleware\AuthMiddleware;
use App\Gateway\Middleware\RateLimitMiddleware;
use App\Gateway\Middleware\CsrfMiddleware;
use App\Logging\FileLogger;
use App\Gateway\Response\ApiResponse;
use App\DTO\ApiResponseDTO;

// 1. Initialize Loggers & Gateway
$fileLogger = new FileLogger(__DIR__ . '/../../logs');
$gateway = new ApiGateway();

// 2. Attach Middleware pipeline
$gateway->add(new RequestLogMiddleware($fileLogger));
$gateway->add(new AuthMiddleware());
$gateway->add(new RateLimitMiddleware($conn));
$gateway->add(new CsrfMiddleware());

// 3. Define route action
$action = function (array $req) use ($conn): ApiResponseDTO {
    $userId = $req['auth_user_id'];
    $config = require __DIR__ . '/../../config/payment.php';

    // Parse input (JSON or form-data)
    $rawInput = file_get_contents("php://input");
    $input = json_decode($rawInput, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    // Bootstrap wallet services
    $userRepo        = new UserRepository($conn);
    $transactionRepo = new TransactionRepository($conn);
    $settingsRepo    = new SettingsRepository($conn);
    $sysLogRepo      = new SystemLogRepository($conn);

    $walletService = new WalletService($conn, $userRepo, $transactionRepo, $settingsRepo, $sysLogRepo);
    $controller    = new WalletController($walletService, $config);

    // Differentiate between Verification vs Order creation
    if (!empty($input['payment_id'])) {
        $controller->handleVerifyPayment($userId, $input);
    } else {
        $controller->handleCreateOrder($userId, $input);
    }

    return ApiResponseDTO::success('Wallet transaction completed.');
};

// 4. Run Gateway Pipeline
$rawInput = file_get_contents("php://input");
$requestContext = json_decode($rawInput, true);
if (!is_array($requestContext)) {
    $requestContext = $_POST;
}
$response = $gateway->handle($requestContext, $action);

ApiResponse::send($response);
