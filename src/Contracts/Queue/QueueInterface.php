<?php

declare(strict_types=1);

namespace App\Contracts\Queue;

/**
 * Queue driver abstraction.
 *
 * WHY: Decouples the application from the queue storage engine.
 * Current: MySQL (DatabaseQueue). Future: Redis, RabbitMQ, SQS, Kafka.
 * Swapping engines = change one line in config/services.php.
 *
 * DESIGN: Jobs are represented as plain arrays for maximum portability.
 * A future enhancement can add a JobInterface for typed jobs.
 */
interface QueueInterface
{
    /**
     * Push a new job onto the queue.
     *
     * @param  array  $job  Associative array with at minimum: user_id, phone, message.
     * @return int          The new job ID.
     */
    public function push(array $job): int;

    /**
     * Pop up to $limit pending jobs from the queue (FIFO).
     *
     * @param  int    $limit  Maximum jobs to retrieve in one batch.
     * @return array          Array of job assoc-arrays.
     */
    public function pop(int $limit = 10): array;

    /**
     * Acknowledge a successfully processed job (mark as sent).
     *
     * @param int $jobId  The job's primary key.
     */
    public function ack(int $jobId): void;

    /**
     * Mark a job as failed and increment retry counter.
     *
     * @param int $jobId     The job's primary key.
     * @param int $maxRetries  Maximum allowed retries before permanent failure.
     */
    public function fail(int $jobId, int $maxRetries = 3): void;

    /**
     * Clean up jobs stuck in 'processing' state for longer than $minutes.
     *
     * @param int $minutes  Age threshold in minutes.
     */
    public function cleanStuck(int $minutes = 10): void;

    /**
     * Return queue depth stats: pending, processing, sent, failed counts.
     *
     * @return array{pending: int, processing: int, sent: int, failed: int}
     */
    public function stats(): array;
}
