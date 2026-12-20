<?php

declare(strict_types=1);

namespace App\Gateway\Middleware;

use App\DTO\ApiResponseDTO;

/**
 * CsrfMiddleware.
 *
 * Enforces CSRF token checks for non-idempotent (POST/PUT/DELETE) requests.
 * Uses helper functions defined in config/db.php.
 */
class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(array $request, callable $next): ApiResponseDTO
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
            $token = $_POST['csrf'] ?? $request['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

            if (empty($token) || !validate_csrf((string)$token)) {
                return ApiResponseDTO::error('Invalid or missing CSRF token.');
            }

            // Safe rotation check
            regenerate_csrf();
        }

        return $next($request);
    }
}
