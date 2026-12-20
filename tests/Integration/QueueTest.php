<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Infrastructure\Queue\NullQueue;

/**
 * Queue Dispatch Integration Tests.
 *
 * Verifies that queue drivers process and fail jobs according to specification contracts.
 */
class QueueTest
{
    public function testNullQueuePushesAndPopsCorrectly(): void
    {
        $queue = new NullQueue();

        $jobData = [
            'user_id' => 1,
            'phone' => '9999999999',
            'message' => 'Test queue integration'
        ];

        $jobId = $queue->push($jobData);
        if ($jobId !== 1) {
            throw new \Exception('Push indexing failed.');
        }

        $popped = $queue->pop(1);
        if (empty($popped) || $popped[0]['phone'] !== '9999999999') {
            throw new \Exception('Pop retrieval failed.');
        }
    }
}
