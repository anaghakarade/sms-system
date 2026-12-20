<?php

declare(strict_types=1);

namespace App\Gateway\Middleware;

use App\DTO\ApiResponseDTO;

/**
 * Interface that all Gateway Middlewares must implement.
 *
 * WHY: Implements request preprocessing (auth, rate limits, CSRF, logging)
 * as a sequential chain of decorators.
 *
 * SOLID: Open-Closed & Single Responsibility.
 */
interface MiddlewareInterface
{
    /**
     * Handle request processing.
     *
     * @param array $request  Global request state and environment variables.
     * @param callable $next  Callback representing the next pipeline action: function(array $req): ApiResponseDTO
     */
    public function handle(array $request, callable $next): ApiResponseDTO;
}
