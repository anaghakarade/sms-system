<?php

declare(strict_types=1);

namespace App\Contracts\Logging;

/**
 * PSR-3 compatible logger interface.
 *
 * WHY: Decouples all code from a specific logging implementation.
 * Swap DatabaseLogger → FileLogger → Monolog with zero service changes.
 *
 * SOLID: Dependency Inversion Principle — high-level services depend on
 * this abstraction, never on a concrete logger class.
 */
interface LoggerInterface
{
    public function emergency(string $message, array $context = []): void;

    public function alert(string $message, array $context = []): void;

    public function critical(string $message, array $context = []): void;

    public function error(string $message, array $context = []): void;

    public function warning(string $message, array $context = []): void;

    public function notice(string $message, array $context = []): void;

    public function info(string $message, array $context = []): void;

    public function debug(string $message, array $context = []): void;

    /**
     * Log a message at an arbitrary level.
     *
     * @param string $level   One of the LogLevel constants.
     * @param string $message Human-readable log message.
     * @param array  $context Optional key-value context data interpolated into the message.
     */
    public function log(string $level, string $message, array $context = []): void;
}
