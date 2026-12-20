<?php
require_once "config/db.php";

$conn->query("CREATE TABLE IF NOT EXISTS rate_limits (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, request_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$conn->query("CREATE TABLE IF NOT EXISTS system_logs (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(50), message TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$conn->query("CREATE TABLE IF NOT EXISTS sms_queue (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, phone VARCHAR(20), message TEXT, status ENUM('pending','processing','sent','failed') DEFAULT 'pending', retry_count INT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");

// Add subtotal + invoice_no columns (ignore if already exist)
$conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS subtotal DECIMAL(10,2) DEFAULT 0");
$conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS invoice_no VARCHAR(50) DEFAULT NULL");
$conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS reference_id VARCHAR(100) DEFAULT NULL");
$conn->query("CREATE UNIQUE INDEX IF NOT EXISTS idx_reference_id ON transactions (reference_id)");

// Add reset token columns to users table
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) DEFAULT NULL");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_expires DATETIME DEFAULT NULL");


// Ensure settings table exists with GST default
$conn->query("CREATE TABLE IF NOT EXISTS settings (id INT PRIMARY KEY, gst_percent DECIMAL(5,2))");
$conn->query("INSERT INTO settings (id, gst_percent) VALUES (1, 18) ON DUPLICATE KEY UPDATE gst_percent=18");

echo "Setup complete.";
