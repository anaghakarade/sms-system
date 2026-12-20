<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

use App\Repositories\UserRepository;
use App\Repositories\SystemLogRepository;
use App\Services\AuthService;
use App\Controllers\AuthController;
use App\Gateway\ApiGateway;
use App\Gateway\Middleware\RequestLogMiddleware;
use App\Logging\FileLogger;
use App\Gateway\Response\ApiResponse;
use App\DTO\ApiResponseDTO;

// 1. Initialize loggers and Gateway (Auth endpoint does NOT require AuthMiddleware or CsrfMiddleware)
$fileLogger = new FileLogger(__DIR__ . '/../../logs');
$gateway = new ApiGateway();

// 2. Attach log middleware
$gateway->add(new RequestLogMiddleware($fileLogger));

// 3. Define action
$action = function (array $req) use ($conn): ApiResponseDTO {
    // Parse input
    $rawInput = file_get_contents("php://input");
    $input = json_decode($rawInput, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $userRepo = new UserRepository($conn);
    $sysLog = new SystemLogRepository($conn);
    $authService = new AuthService($userRepo, $sysLog);
    $controller = new AuthController($authService);

    $authAction = $input['action'] ?? 'login';

    if ($authAction === 'register') {
        $result = $controller->handleRegister($input);
    } else {
        $result = $controller->handleLogin($input);
    }

    if ($result['success']) {
        return ApiResponseDTO::success($result['message'], ['user_id' => $result['user'] ? $result['user']['id'] : null]);
    }

    return ApiResponseDTO::error($result['message']);
};

// 4. Run Gateway Pipeline
$rawInput = file_get_contents("php://input");
$requestContext = json_decode($rawInput, true);
if (!is_array($requestContext)) {
    $requestContext = $_POST;
}
$response = $gateway->handle($requestContext, $action);

ApiResponse::send($response);
