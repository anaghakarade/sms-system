<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Contracts\Queue\QueueInterface;

/**
 * Null Queue driver (No-op) for testing purposes.
 */
class NullQueue implements QueueInterface
{
    private array $jobs = [];
    private int $counter = 0;

    public function push(array $job): int
    {
        $this->counter++;
        $job['id'] = $this->counter;
        $job['status'] = 'pending';
        $this->jobs[$this->counter] = $job;
        return $this->counter;
    }

    public function pop(int $limit = 10): array
    {
        $pending = [];
        foreach ($this->jobs as $id => $job) {
            if ($job['status'] === 'pending') {
                $this->jobs[$id]['status'] = 'processing';
                $pending[] = $this->jobs[$id];
                if (count($pending) >= $limit) {
                    break;
                }
            }
        }
        return $pending;
    }

    public function ack(int $jobId): void
    {
        if (isset($this->jobs[$jobId])) {
            $this->jobs[$jobId]['status'] = 'sent';
        }
    }

    public function fail(int $jobId, int $maxRetries = 3): void
    {
        if (isset($this->jobs[$jobId])) {
            $this->jobs[$jobId]['status'] = 'failed';
        }
    }

    public function cleanStuck(int $minutes = 10): void
    {
        // No-op
    }

    public function stats(): array
    {
        $stats = ['pending' => 0, 'processing' => 0, 'sent' => 0, 'failed' => 0];
        foreach ($this->jobs as $job) {
            $status = $job['status'];
            if (isset($stats[$status])) {
                $stats[$status]++;
            }
        }
        return $stats;
    }
}
