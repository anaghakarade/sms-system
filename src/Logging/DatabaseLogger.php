<?php

declare(strict_types=1);

namespace App\Logging;

use mysqli;

/**
 * Database Logger.
 *
 * WHY: Backwards compatibility with the existing system_logs table format.
 * Relies on mysqli dependency injection.
 */
class DatabaseLogger extends AbstractLogger
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $interpolated = $this->interpolate($message, $context);
        if (!empty($context)) {
            $interpolated .= ' | Context: ' . json_encode($context);
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO system_logs (type, message) VALUES (?, ?)"
        );
        $stmt->bind_param('ss', $level, $interpolated);
        $stmt->execute();
    }
}
