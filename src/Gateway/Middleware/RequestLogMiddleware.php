<?php

declare(strict_types=1);

namespace App\Gateway\Middleware;

use App\DTO\ApiResponseDTO;
use App\Contracts\Logging\LoggerInterface;

/**
 * RequestLogMiddleware.
 *
 * Generates X-Request-ID and Correlation-ID.
 * Logs incoming request profiles and final outcomes to FileLogger.
 */
class RequestLogMiddleware implements MiddlewareInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function handle(array $request, callable $next): ApiResponseDTO
    {
        // 1. Generate Request ID if not provided by client
        $requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? bin2hex(random_bytes(16));
        $request['request_id'] = $requestId;
        
        // Output Request ID header
        if (!headers_sent()) {
            header("X-Request-ID: {$requestId}");
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $this->logger->info("Incoming request: {method} {uri} from {ip}", [
            'method' => $method,
            'uri' => $uri,
            'ip' => $ip,
            'request_id' => $requestId
        ]);

        $start = microtime(true);
        
        // 2. Process next middleware
        $response = $next($request);

        $duration = round((microtime(true) - $start) * 1000, 2);

        $this->logger->info("Response sent: status={status} duration={duration}ms", [
            'status' => $response->status,
            'duration' => $duration,
            'request_id' => $requestId
        ]);

        // Inject request_id into the response DTO
        return new ApiResponseDTO(
            $response->status,
            $response->message,
            $response->data,
            $requestId
        );
    }
}
