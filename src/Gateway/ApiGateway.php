<?php

declare(strict_types=1);

namespace App\Gateway;

use App\Gateway\Middleware\MiddlewareInterface;
use App\DTO\ApiResponseDTO;

/**
 * API Gateway request handler.
 *
 * WHY: Reusable request routing interceptor. Runs a pipeline of middlewares
 * (authentication, logging, rate limiting, csrf check) before delegating to the actual controller.
 *
 * SOLID: Open-Closed Principle. New interceptors can be attached to the gateway
 * without changing the route actions.
 */
class ApiGateway
{
    /**
     * @var MiddlewareInterface[]
     */
    private array $middlewares = [];

    /**
     * Add a middleware to the pipeline.
     */
    public function add(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    /**
     * Execute the pipeline and run the target core action.
     *
     * @param array $request Request context variables.
     * @param callable $coreAction Core action to run: function(array $req): ApiResponseDTO
     */
    public function handle(array $request, callable $coreAction): ApiResponseDTO
    {
        // Construct the onion middleware pipeline
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            function (callable $next, MiddlewareInterface $middleware) {
                return function (array $req) use ($middleware, $next): ApiResponseDTO {
                    return $middleware->handle($req, $next);
                };
            },
            $coreAction
        );

        return $pipeline($request);
    }
}
