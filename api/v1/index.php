<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

use App\DTO\ApiResponseDTO;
use App\Gateway\Response\ApiResponse;

// Front Controller Info
$data = [
    'name' => 'SMSFlow API Gateway',
    'version' => '1.0.0',
    'endpoints' => [
        'GET /health' => 'System diagnostics check',
        'POST /sms' => 'Send single/bulk SMS messages',
        'POST /wallet' => 'Razorpay wallet credit actions',
        'POST /auth' => 'Standard user session login & signup',
    ]
];

$response = ApiResponseDTO::success('Welcome to SMSFlow API', $data);
ApiResponse::send($response);
