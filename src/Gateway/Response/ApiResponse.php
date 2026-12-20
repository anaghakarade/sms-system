<?php

declare(strict_types=1);

namespace App\Gateway\Response;

use App\DTO\ApiResponseDTO;

/**
 * HTTP helper to format and output standardized JSON envelopes.
 */
class ApiResponse
{
    /**
     * Send a JSON response and terminate execution.
     */
    public static function send(ApiResponseDTO $dto, int $httpCode = 200): void
    {
        // Prevent outputs if headers already sent
        if (!headers_sent()) {
            http_response_code($httpCode);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode($dto->toArray(), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }
}
