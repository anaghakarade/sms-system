<?php
/**
 * SmsRepository
 *
 * Handles all database operations for `sms_queue` and `sms_logs`.
 */

namespace App\Repositories;

class SmsRepository
{
    private \mysqli $conn;

    public function __construct(\mysqli $conn)
    {
        $this->conn = $conn;
    }

    // ─── Queue ──────────────────────────────────────────────────────────────

    /** Push one phone number into the SMS queue. */
    public function enqueue(int $userId, string $phone, string $message): int
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO sms_queue (user_id, phone, message) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iss", $userId, $phone, $message);
        $stmt->execute();
        return (int)$this->conn->insert_id;
    }

    /** Pull the next N pending jobs from the queue, ordered FIFO. */
    public function pendingJobs(int $limit = 10): array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM sms_queue WHERE status = 'pending' ORDER BY created_at ASC LIMIT ?"
        );
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Mark a queue row as sent. */
    public function markSent(int $queueId): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE sms_queue SET status = 'sent', sent_at = NOW() WHERE id = ?"
        );
        $stmt->bind_param("i", $queueId);
        $stmt->execute();
    }

    /** Mark a queue row as failed. */
    public function markFailed(int $queueId): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE sms_queue SET status = 'failed' WHERE id = ?"
        );
        $stmt->bind_param("i", $queueId);
        $stmt->execute();
    }

    /**
     * Fetch paginated queue rows for the admin queue monitor.
     * Returns ['data' => array, 'total' => int]
     */
    public function paginatedQueue(string $statusFilter = '', int $page = 1, int $perPage = 20): array
    {
        $where  = '';
        $params = [];
        $types  = '';

        if ($statusFilter !== '') {
            $where    = " WHERE status = ?";
            $params[] = $statusFilter;
            $types    = "s";
        }

        $stmtCount = $this->conn->prepare("SELECT COUNT(*) as total FROM sms_queue" . $where);
        if ($types !== '') {
            $stmtCount->bind_param($types, ...$params);
        }
        $stmtCount->execute();
        $total = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);

        $offset = ($page - 1) * $perPage;
        $sql    = "SELECT q.id, q.phone, q.message, q.status, q.created_at, q.sent_at, u.email
                   FROM sms_queue q
                   JOIN users u ON u.id = q.user_id" .
                   $where .
                   " ORDER BY q.created_at DESC LIMIT ? OFFSET ?";
        $stmtData = $this->conn->prepare($sql);
        $params[] = $perPage;
        $params[] = $offset;
        $types   .= "ii";
        $stmtData->bind_param($types, ...$params);
        $stmtData->execute();
        $data = $stmtData->get_result()->fetch_all(MYSQLI_ASSOC);

        return ['data' => $data, 'total' => $total];
    }

    // ─── Logs ────────────────────────────────────────────────────────────────

    /** Write a delivered-SMS record to sms_logs. */
    public function logDelivered(int $userId, string $phone, float $cost, string $sid): void
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO sms_logs (user_id, phone, cost, twilio_sid) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("isds", $userId, $phone, $cost, $sid);
        $stmt->execute();
    }

    /**
     * Paginated SMS logs for a user.
     * Returns ['data' => array, 'total' => int]
     */
    public function paginatedForUser(
        int $userId,
        array $filters = [],
        int $page = 1,
        int $limit = 10
    ): array {
        $where  = " WHERE user_id = ?";
        $params = [$userId];
        $types  = "i";

        if (!empty($filters['phone'])) {
            $like     = '%' . $filters['phone'] . '%';
            $where   .= " AND phone LIKE ?";
            $params[] = $like;
            $types   .= "s";
        }
        if (!empty($filters['from_date'])) {
            $where   .= " AND DATE(created_at) >= ?";
            $params[] = $filters['from_date'];
            $types   .= "s";
        }
        if (!empty($filters['to_date'])) {
            $where   .= " AND DATE(created_at) <= ?";
            $params[] = $filters['to_date'];
            $types   .= "s";
        }

        $stmtCount = $this->conn->prepare("SELECT COUNT(*) as total FROM sms_logs" . $where);
        $stmtCount->bind_param($types, ...$params);
        $stmtCount->execute();
        $total = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);

        $offset   = ($page - 1) * $limit;
        $stmtData = $this->conn->prepare(
            "SELECT id, phone, cost, twilio_sid, created_at FROM sms_logs" . $where .
            " ORDER BY created_at DESC LIMIT ? OFFSET ?"
        );
        $params[] = $limit;
        $params[] = $offset;
        $types   .= "ii";
        $stmtData->bind_param($types, ...$params);
        $stmtData->execute();
        $data = $stmtData->get_result()->fetch_all(MYSQLI_ASSOC);

        return ['data' => $data, 'total' => $total];
    }

    /** Total SMS dispatched count. */
    public function countSent(): int
    {
        $result = $this->conn->query("SELECT COUNT(*) as c FROM sms_logs");
        return (int)($result->fetch_assoc()['c'] ?? 0);
    }

    /** Total SMS cost across all time. */
    public function totalRevenue(): float
    {
        $result = $this->conn->query("SELECT SUM(cost) as r FROM sms_logs");
        return (float)($result->fetch_assoc()['r'] ?? 0.0);
    }

    /** Daily sent SMS counts for the last N days. */
    public function dailyStats(int $days = 30): array
    {
        $stmt = $this->conn->prepare("
            SELECT DATE(created_at) as day, COUNT(*) as count
            FROM sms_logs
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY day ASC
        ");
        $stmt->bind_param("i", $days);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
