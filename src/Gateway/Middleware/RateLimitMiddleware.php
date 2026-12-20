<?php

declare(strict_types=1);

namespace App\Gateway\Middleware;

use App\DTO\ApiResponseDTO;
use mysqli;

/**
 * RateLimitMiddleware.
 *
 * Implements standard rate limits (10 requests per minute per user).
 * Persists limit metadata to rate_limits DB table.
 */
class RateLimitMiddleware implements MiddlewareInterface
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function handle(array $request, callable $next): ApiResponseDTO
    {
        $userId = $request['auth_user_id'] ?? null;
        if ($userId === null) {
            return $next($request);
        }

        // 1. Rate limit lookup
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) as total FROM rate_limits 
             WHERE user_id = ? AND request_time > NOW() - INTERVAL 1 MINUTE"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $total = (int)($res['total'] ?? 0);

        if ($total >= 10) {
            return ApiResponseDTO::error('Rate limit exceeded. Maximum 10 requests per minute.');
        }

        // 2. Log this request
        $stmtInsert = $this->conn->prepare("INSERT INTO rate_limits (user_id) VALUES (?)");
        $stmtInsert->bind_param('i', $userId);
        $stmtInsert->execute();

        return $next($request);
    }
}
