<?php
/**
 * TransactionRepository
 *
 * Handles all database operations for the `transactions` table.
 */

namespace App\Repositories;

class TransactionRepository
{
    private \mysqli $conn;

    public function __construct(\mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Insert a new transaction record. Returns the new transaction ID. */
    public function create(
        int $userId,
        float $amount,
        float $gst,
        float $total,
        string $type,
        string $referenceId = ''
    ): int {
        $stmt = $this->conn->prepare(
            "INSERT INTO transactions (user_id, amount, gst, total, transaction_type, reference_id)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("idddss", $userId, $amount, $gst, $total, $type, $referenceId);
        $stmt->execute();
        return (int)$this->conn->insert_id;
    }

    /** Check if a reference ID already exists (duplicate payment guard). */
    public function referenceExists(string $referenceId): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT id FROM transactions WHERE reference_id = ? LIMIT 1"
        );
        $stmt->bind_param("s", $referenceId);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    /**
     * Fetch paginated transactions for a user with optional filters.
     * Returns ['data' => array, 'total' => int]
     */
    public function paginatedForUser(
        int $userId,
        array $filters = [],
        int $page = 1,
        int $limit = 10
    ): array {
        $where = " WHERE user_id = ?";
        $params = [$userId];
        $types  = "i";

        if (!empty($filters['txn_id'])) {
            $where   .= " AND id = ?";
            $params[] = (int)$filters['txn_id'];
            $types   .= "i";
        }
        if (!empty($filters['txn_type'])) {
            $where   .= " AND transaction_type = ?";
            $params[] = $filters['txn_type'];
            $types   .= "s";
        }
        if (!empty($filters['amount'])) {
            $where   .= " AND amount = ?";
            $params[] = (float)$filters['amount'];
            $types   .= "d";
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

        // Total count
        $stmtCount = $this->conn->prepare("SELECT COUNT(*) as total FROM transactions" . $where);
        $stmtCount->bind_param($types, ...$params);
        $stmtCount->execute();
        $total = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);

        // Paginated data
        $offset       = ($page - 1) * $limit;
        $stmtData     = $this->conn->prepare(
            "SELECT id, created_at, amount, gst, total, transaction_type
             FROM transactions" . $where . " ORDER BY created_at DESC LIMIT ? OFFSET ?"
        );
        $params[]     = $limit;
        $params[]     = $offset;
        $types       .= "ii";
        $stmtData->bind_param($types, ...$params);
        $stmtData->execute();
        $data = $stmtData->get_result()->fetch_all(MYSQLI_ASSOC);

        return ['data' => $data, 'total' => $total];
    }

    /** Fetch all transactions joined with user email for admin view. */
    public function allWithUser(): array
    {
        $result = $this->conn->query("
            SELECT t.*, u.email
            FROM transactions t
            JOIN users u ON u.id = t.user_id
            ORDER BY t.created_at DESC
        ");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** Aggregate stats for a single user: total recharged and spent. */
    public function userStats(int $userId): array
    {
        $stmt = $this->conn->prepare("
            SELECT
                COUNT(*) as total_tx,
                SUM(CASE WHEN transaction_type='recharge' THEN total ELSE 0 END) as total_recharged,
                SUM(CASE WHEN transaction_type='usage'    THEN total ELSE 0 END) as total_spent
            FROM transactions
            WHERE user_id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?? [];
    }
}
