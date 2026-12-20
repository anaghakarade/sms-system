<?php
session_start();
header('Content-Type: application/json');

require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Base filters
$filter_sql = " WHERE user_id = ?";
$params = [$user_id];
$types = "i";

// Filters
if (!empty($_GET['phone'])) {
    $filter_sql .= " AND phone LIKE ?";
    $params[] = '%' . $_GET['phone'] . '%';
    $types .= "s";
}

if (!empty($_GET['status'])) {
    $filter_sql .= " AND status = ?";
    $params[] = $_GET['status'];
    $types .= "s";
}

if (!empty($_GET['from_date'])) {
    $from_date = $_GET['from_date'] . " 00:00:00";
    $filter_sql .= " AND created_at >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($_GET['to_date'])) {
    $to_date = $_GET['to_date'] . " 23:59:59";
    $filter_sql .= " AND created_at <= ?";
    $params[] = $to_date;
    $types .= "s";
}

// 1. Get Total Count
$count_query = "SELECT COUNT(*) as total FROM sms_logs" . $filter_sql;
$stmt_count = $conn->prepare($count_query);
$stmt_count->bind_param($types, ...$params);
$stmt_count->execute();
$total_records = $stmt_count->get_result()->fetch_assoc()['total'] ?? 0;

// Pagination variables
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
if ($limit < 1) $limit = 10;
if ($limit > 100) $limit = 100; // safety ceiling

$total_pages = ceil($total_records / $limit);
if ($total_pages < 1) $total_pages = 1;
if ($page > $total_pages) $page = $total_pages;

$offset = ($page - 1) * $limit;

// 2. Fetch Paginated Records
$sql = "SELECT id, phone, message, status, DATE_FORMAT(created_at, '%d %b %Y %H:%i') as created_at 
        FROM sms_logs" . $filter_sql . " ORDER BY id DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);

$paginated_params = array_merge($params, [$limit, $offset]);
$paginated_types = $types . "ii";

$stmt->bind_param($paginated_types, ...$paginated_params);
$stmt->execute();
$result = $stmt->get_result();

$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

echo json_encode([
    "status" => "success",
    "data" => $logs,
    "pagination" => [
        "current_page" => $page,
        "per_page" => $limit,
        "total_records" => (int)$total_records,
        "total_pages" => $total_pages
    ]
]);
exit;
