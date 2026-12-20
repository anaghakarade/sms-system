<?php

declare(strict_types=1);

namespace App\Logging;

/**
 * File Logger supporting daily log rotation.
 *
 * WHY: Writes diagnostic logs to the local filesystem. Highly useful for API requests,
 * request tracing, and diagnostics without cluttering the database.
 */
class FileLogger extends AbstractLogger
{
    private string $logDir;

    public function __construct(string $logDir)
    {
        $this->logDir = rtrim($logDir, '/\\');
    }

    public function log(string $level, string $message, array $context = []): void
    {
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0755, true);
        }

        $date = date('Y-m-d');
        $filePath = $this->logDir . DIRECTORY_SEPARATOR . 'app-' . $date . '.log';

        $timestamp = date('Y-m-d H:i:s.v');
        $interpolated = $this->interpolate($message, $context);
        
        $contextStr = !empty($context) ? ' ' . json_encode($context) : '';
        $entry = sprintf("[%s] [%s] %s%s\n", $timestamp, strtoupper($level), $interpolated, $contextStr);

        file_put_contents($filePath, $entry, FILE_APPEND | LOCK_EX);
    }
}
