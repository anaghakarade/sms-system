<?php
session_start();
header('Content-Type: application/json');

require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Base query
$sql = "SELECT id, phone, message, status, DATE_FORMAT(created_at, '%d %b %Y %H:%i') as created_at 
        FROM sms_logs 
        WHERE user_id = ?";

$params = [$user_id];
$types = "i";

// Filters
if (!empty($_GET['phone'])) {
    $sql .= " AND phone LIKE ?";
    $params[] = '%' . $_GET['phone'] . '%';
    $types .= "s";
}

if (!empty($_GET['status'])) {
    $sql .= " AND status = ?";
    $params[] = $_GET['status'];
    $types .= "s";
}

if (!empty($_GET['from_date'])) {
    $from_date = $_GET['from_date'] . " 00:00:00";
    $sql .= " AND created_at >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($_GET['to_date'])) {
    $to_date = $_GET['to_date'] . " 23:59:59";
    $sql .= " AND created_at <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY id DESC LIMIT 500"; // limit for UI safety

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

echo json_encode($logs);
exit;
