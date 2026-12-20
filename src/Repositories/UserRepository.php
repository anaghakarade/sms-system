<?php
/**
 * UserRepository
 * 
 * Handles all database operations for the `users` table.
 * Called by Services and Controllers — never directly from page scripts.
 */

namespace App\Repositories;

class UserRepository
{
    private \mysqli $conn;

    public function __construct(\mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Find a user by their primary key. Returns assoc array or null. */
    public function findById(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, email, balance, role FROM users WHERE id = ? LIMIT 1"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result ?: null;
    }

    /** Find a user by email address. Returns assoc array or null. */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, email, password, balance, role FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result ?: null;
    }

    /** Fetch all non-admin users with SMS count. */
    public function allWithSmsCount(): array
    {
        $result = $this->conn->query("
            SELECT u.id, u.email, u.balance, u.role,
            (SELECT COUNT(*) FROM sms_logs s WHERE s.user_id = u.id) AS total_sms
            FROM users u
            ORDER BY u.id DESC
        ");
        return $result->fetch_all(MYSQLI_ASSOC) ?? [];
    }

    /** Get the current balance for a user (with row-level lock for transactions). */
    public function getBalanceForUpdate(int $id): ?float
    {
        $stmt = $this->conn->prepare(
            "SELECT balance FROM users WHERE id = ? FOR UPDATE"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? (float)$row['balance'] : null;
    }

    /** Atomically deduct amount from balance — only succeeds if balance >= amount. */
    public function deductBalance(int $id, float $amount): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?"
        );
        $stmt->bind_param("did", $amount, $id, $amount);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    /** Credit (add) amount to user balance. */
    public function creditBalance(int $id, float $amount): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE users SET balance = balance + ? WHERE id = ?"
        );
        $stmt->bind_param("di", $amount, $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    /** Debit (subtract) amount from user balance. */
    public function debitBalance(int $id, float $amount): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE users SET balance = balance - ? WHERE id = ?"
        );
        $stmt->bind_param("di", $amount, $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    /** Get the current plain balance (no lock). */
    public function getBalance(int $id): float
    {
        $stmt = $this->conn->prepare("SELECT balance FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? (float)$row['balance'] : 0.0;
    }

    /** Store a password reset token and expiry for a user. */
    public function setResetToken(int $id, string $token, string $expires): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?"
        );
        $stmt->bind_param("ssi", $token, $expires, $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    /** Find user by a valid (non-expired) reset token. */
    public function findByResetToken(string $token): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, email FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1"
        );
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result ?: null;
    }

    /** Update user password and clear the reset token. */
    public function resetPassword(int $id, string $hashedPassword): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?"
        );
        $stmt->bind_param("si", $hashedPassword, $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    /** Create a new user. Returns the new user ID or 0 on failure. */
    public function create(string $email, string $hashedPassword): int
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO users (email, password, role, balance) VALUES (?, ?, 'user', 0.00)"
        );
        $stmt->bind_param("ss", $email, $hashedPassword);
        $stmt->execute();
        return (int)$this->conn->insert_id;
    }

    /** Get total count of non-admin users. */
    public function countUsers(): int
    {
        $result = $this->conn->query("SELECT COUNT(*) as c FROM users WHERE role='user'");
        return (int)($result->fetch_assoc()['c'] ?? 0);
    }

    /** Get sum of all user balances. */
    public function totalBalance(): float
    {
        $result = $this->conn->query("SELECT SUM(balance) as b FROM users");
        return (float)($result->fetch_assoc()['b'] ?? 0.0);
    }
}
