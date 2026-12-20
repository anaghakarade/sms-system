<?php
/**
 * SettingsRepository
 *
 * Handles all database operations for the `settings` table (single-row config store).
 */

namespace App\Repositories;

class SettingsRepository
{
    private \mysqli $conn;

    public function __construct(\mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Fetch the single settings row. */
    public function get(): ?array
    {
        $result = $this->conn->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        return $result->fetch_assoc() ?: null;
    }

    /** Update a single key-value float setting (currently only gst_percent). */
    public function setGst(float $percent): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE settings SET gst_percent = ? WHERE id = 1"
        );
        $stmt->bind_param("d", $percent);
        $stmt->execute();
        return !$stmt->error;
    }

    /** Get the current GST percentage as a float (defaults to 18.0). */
    public function getGst(): float
    {
        $row = $this->get();
        return (float)($row['gst_percent'] ?? 18.0);
    }
}
