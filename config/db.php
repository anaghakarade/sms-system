<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if none exists
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$conn = new mysqli("localhost", "root", "", "sms_system");
if ($conn->connect_error) {
  die("DB Connection Failed: " . $conn->connect_error);
}
