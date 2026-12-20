<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

use App\DTO\ApiResponseDTO;
use App\Gateway\Response\ApiResponse;

// 1. Check Database connection
$dbStatus = 'disconnected';
if (isset($conn) && !$conn->connect_error) {
    // Perform simple query to verify active connectivity
    $res = $conn->query("SELECT 1");
    if ($res) {
        $dbStatus = 'connected';
    }
}

// 2. Check Queue depth or connection (check if table exists)
$queueStatus = 'unavailable';
if ($dbStatus === 'connected') {
    $res = $conn->query("SHOW TABLES LIKE 'sms_queue'");
    if ($res && $res->num_rows > 0) {
        $queueStatus = 'running';
    }
}

// 3. SMS Provider status check (mock or active check)
$services = require __DIR__ . '/../../config/services.php';
$smsProvider = $services['sms_provider'] ?? 'unknown';

$data = [
    'status'       => 'ok',
    'version'      => '1.0.0',
    'database'     => $dbStatus,
    'queue'        => $queueStatus,
    'sms_provider' => $smsProvider,
    'timestamp'    => date('Y-m-d H:i:s'),
];

$response = ApiResponseDTO::success('System Health Status', $data);
ApiResponse::send($response);
