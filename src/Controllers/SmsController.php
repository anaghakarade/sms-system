<?php
/**
 * SmsController
 *
 * Thin HTTP adapter for the SMS send endpoint.
 * Reads POST data → delegates to SmsService → emits JSON.
 */

namespace App\Controllers;

use App\Services\SmsService;

class SmsController
{
    private SmsService $smsService;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    /**
     * Handle a POST send-SMS request.
     * Validates CSRF, extracts phones + message, delegates to service.
     * Emits JSON response and exits.
     */
    public function handleSend(int $userId, array $post): void
    {
        header('Content-Type: application/json');

        // CSRF check
        if (!validate_csrf($post['csrf'] ?? '')) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token']);
            exit;
        }
        regenerate_csrf();

        $phoneRaw    = $post['phone']   ?? '';
        $messageText = trim($post['message'] ?? 'OTP message sent');
        $phones      = array_map('trim', explode(',', $phoneRaw));

        $result = $this->smsService->dispatch($userId, $phones, $messageText);

        echo json_encode($result);
        exit;
    }
}
