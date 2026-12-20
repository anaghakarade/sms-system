<?php

declare(strict_types=1);

namespace App\Gateway\Middleware;

use App\DTO\ApiResponseDTO;

/**
 * AuthMiddleware.
 *
 * Checks if a session user is logged in.
 * (Will support API Key auth guards in Phase B).
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function handle(array $request, callable $next): ApiResponseDTO
    {
        // For CLI or worker scripts, bypass auth check
        if (php_sapi_name() === 'cli') {
            return $next($request);
        }

        // Basic check for session login.
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            return ApiResponseDTO::error('Unauthorized. Authentication required.');
        }

        // Propagate authenticated user context down the request array
        $request['auth_user_id'] = (int)$_SESSION['user_id'];
        $request['auth_user_role'] = $_SESSION['user_role'] ?? 'user';

        return $next($request);
    }
}
