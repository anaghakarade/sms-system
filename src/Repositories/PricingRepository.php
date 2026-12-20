<?php
/**
 * PricingRepository
 *
 * Handles all database operations for `pricing_slabs`.
 */

namespace App\Repositories;

class PricingRepository
{
    private \mysqli $conn;

    public function __construct(\mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Fetch all slabs ordered by min_amount. */
    public function all(): array
    {
        $result = $this->conn->query(
            "SELECT * FROM pricing_slabs ORDER BY min_amount ASC"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** Look up the applicable slab for a given wallet balance. Returns slab or null. */
    public function findSlabForBalance(float $balance): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT sms_cost FROM pricing_slabs
             WHERE ? >= min_amount
             ORDER BY min_amount DESC
             LIMIT 1"
        );
        $stmt->bind_param("d", $balance);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    /** Create a new pricing slab. Returns new ID or 0. */
    public function create(float $min, float $max, float $cost, int $validity): int
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO pricing_slabs (min_amount, max_amount, sms_cost, validity_days) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("dddi", $min, $max, $cost, $validity);
        $stmt->execute();
        return (int)$this->conn->insert_id;
    }

    /** Update an existing slab. Returns true on success. */
    public function update(int $id, float $min, float $max, float $cost, int $validity): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE pricing_slabs SET min_amount = ?, max_amount = ?, sms_cost = ?, validity_days = ? WHERE id = ?"
        );
        $stmt->bind_param("dddii", $min, $max, $cost, $validity, $id);
        $stmt->execute();
        return $stmt->affected_rows >= 0 && !$stmt->error;
    }

    /** Delete a slab by ID. Returns true on success. */
    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM pricing_slabs WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }
}
