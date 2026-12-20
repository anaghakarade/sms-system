<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

use App\Repositories\UserRepository;
use App\Repositories\SmsRepository;
use App\Repositories\PricingRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SystemLogRepository;
use App\Services\SmsService;
use App\Controllers\SmsController;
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
    
    // Bootstrap services
    $userRepo        = new UserRepository($conn);
    $smsRepo         = new SmsRepository($conn);
    $pricingRepo     = new PricingRepository($conn);
    $transactionRepo = new TransactionRepository($conn);
    $sysLogRepo      = new SystemLogRepository($conn);

    $smsService = new SmsService($conn, $userRepo, $smsRepo, $pricingRepo, $transactionRepo, $sysLogRepo);
    $controller = new SmsController($smsService);

    // Call the controller. The controller handles json_encode output directly inside handleSend.
    // To fit within our ApiGateway pipeline, let's execute the controller action.
    // If the controller exits inside handleSend, that's fine. We capture the call.
    $controller->handleSend($userId, $_POST);

    // Fallback response (should normally be unreachable due to controller exit)
    return ApiResponseDTO::success('SMS dispatch completed.');
};

// 4. Run Gateway Pipeline
$requestContext = $_POST;
$response = $gateway->handle($requestContext, $action);

ApiResponse::send($response);
