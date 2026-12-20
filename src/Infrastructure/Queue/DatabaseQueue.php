<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Contracts\Queue\QueueInterface;
use mysqli;

/**
 * Database Queue driver.
 *
 * Implements SMS queue operations on top of the mysql `sms_queue` table.
 */
class DatabaseQueue implements QueueInterface
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function push(array $job): int
    {
        $userId = (int)($job['user_id'] ?? 0);
        $phone = (string)($job['phone'] ?? '');
        $message = (string)($job['message'] ?? '');

        $stmt = $this->conn->prepare(
            "INSERT INTO sms_queue (user_id, phone, message, status) VALUES (?, ?, ?, 'pending')"
        );
        $stmt->bind_param('iss', $userId, $phone, $message);
        $stmt->execute();

        return (int)$this->conn->insert_id;
    }

    public function pop(int $limit = 10): array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM sms_queue 
             WHERE status = 'pending' OR (status = 'failed' AND retry_count < 3) 
             ORDER BY created_at ASC LIMIT ?"
        );
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        
        $jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Mark them as processing immediately to lock them
        if (!empty($jobs)) {
            $ids = array_column($jobs, 'id');
            $idList = implode(',', array_map('intval', $ids));
            $this->conn->query("UPDATE sms_queue SET status = 'processing' WHERE id IN ($idList)");
        }

        return $jobs;
    }

    public function ack(int $jobId): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE sms_queue SET status = 'sent', sent_at = NOW() WHERE id = ?"
        );
        $stmt->bind_param('i', $jobId);
        $stmt->execute();
    }

    public function fail(int $jobId, int $maxRetries = 3): void
    {
        // Fetch current retry count
        $stmtCheck = $this->conn->prepare("SELECT retry_count FROM sms_queue WHERE id = ?");
        $stmtCheck->bind_param('i', $jobId);
        $stmtCheck->execute();
        $res = $stmtCheck->get_result()->fetch_assoc();
        $retryCount = $res ? (int)$res['retry_count'] : 0;

        $newRetry = $retryCount + 1;
        $status = $newRetry >= $maxRetries ? 'failed' : 'pending'; // retryable

        $stmt = $this->conn->prepare(
            "UPDATE sms_queue SET status = ?, retry_count = ? WHERE id = ?"
        );
        $stmt->bind_param('sii', $status, $newRetry, $jobId);
        $stmt->execute();
    }

    public function cleanStuck(int $minutes = 10): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE sms_queue SET status = 'pending' 
             WHERE status = 'processing' AND created_at < NOW() - INTERVAL ? MINUTE"
        );
        $stmt->bind_param('i', $minutes);
        $stmt->execute();
    }

    public function stats(): array
    {
        $res = $this->conn->query(
            "SELECT status, COUNT(*) as count FROM sms_queue GROUP BY status"
        );
        
        $stats = ['pending' => 0, 'processing' => 0, 'sent' => 0, 'failed' => 0];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $status = $row['status'];
                if (array_key_exists($status, $stats)) {
                    $stats[$status] = (int)$row['count'];
                }
            }
        }

        return $stats;
    }
}
