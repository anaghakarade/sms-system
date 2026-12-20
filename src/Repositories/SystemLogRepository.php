<?php
/**
 * SystemLogRepository
 *
 * Handles all database operations for the `system_logs` table.
 */

namespace App\Repositories;

class SystemLogRepository
{
    private \mysqli $conn;

    public function __construct(\mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Insert a new system log entry. */
    public function log(string $type, string $message): void
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO system_logs (type, message) VALUES (?, ?)"
        );
        $stmt->bind_param("ss", $type, $message);
        $stmt->execute();
    }

    /** Fetch all log rows ordered by newest first. */
    public function all(): array
    {
        $result = $this->conn->query(
            "SELECT * FROM system_logs ORDER BY created_at DESC"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Paginated logs with optional type filter.
     * Returns ['data' => array, 'total' => int]
     */
    public function paginated(string $typeFilter = '', int $page = 1, int $perPage = 20): array
    {
        $where  = '';
        $params = [];
        $types  = '';

        if ($typeFilter !== '') {
            $where    = " WHERE type = ?";
            $params[] = $typeFilter;
            $types    = "s";
        }

        $stmtCount = $this->conn->prepare("SELECT COUNT(*) as total FROM system_logs" . $where);
        if ($types !== '') {
            $stmtCount->bind_param($types, ...$params);
        }
        $stmtCount->execute();
        $total = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);

        $offset   = ($page - 1) * $perPage;
        $stmtData = $this->conn->prepare(
            "SELECT * FROM system_logs" . $where .
            " ORDER BY created_at DESC LIMIT ? OFFSET ?"
        );
        $params[] = $perPage;
        $params[] = $offset;
        $types   .= "ii";
        $stmtData->bind_param($types, ...$params);
        $stmtData->execute();
        $data = $stmtData->get_result()->fetch_all(MYSQLI_ASSOC);

        return ['data' => $data, 'total' => $total];
    }

    /** Delete log entries older than N days. */
    public function prune(int $days = 90): int
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM system_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)"
        );
        $stmt->bind_param("i", $days);
        $stmt->execute();
        return $stmt->affected_rows;
    }
}
