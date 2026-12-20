<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Standardized DTO for outbound JSON API responses.
 *
 * WHY: Establishes a predictable enterprise response contract (Envelope pattern).
 * All HTTP APIs will serialize this class to JSON.
 */
final class ApiResponseDTO
{
    /**
     * @param string $status "success" or "error"
     * @param string $message A descriptive message
     * @param mixed $data Optional payload data
     * @param string|null $requestId Unique tracking ID for request debugging
     */
    public function __construct(
        public readonly string  $status,
        public readonly string  $message,
        public readonly mixed   $data = null,
        public readonly ?string $requestId = null,
    ) {}

    public static function success(string $message, mixed $data = null, ?string $requestId = null): self
    {
        return new self('success', $message, $data, $requestId);
    }

    public static function error(string $message, mixed $data = null, ?string $requestId = null): self
    {
        return new self('error', $message, $data, $requestId);
    }

    /**
     * Convert to array for json_encode serialization.
     */
    public function toArray(): array
    {
        $arr = [
            'status' => $this->status,
            'message' => $this->message,
        ];

        if ($this->data !== null) {
            $arr['data'] = $this->data;
        }

        if ($this->requestId !== null) {
            $arr['request_id'] = $this->requestId;
        }

        return $arr;
    }
}
