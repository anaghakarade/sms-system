<?php
session_start();
require_once "../config/db.php";

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])){
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Prepare base filters
$filter_sql = " WHERE user_id = ?";
$params = [$user_id];
$types = "i";

if(!empty($_GET['txn_id'])){
    $filter_sql .= " AND id = ?";
    $params[] = (int)$_GET['txn_id'];
    $types .= "i";
}

if(!empty($_GET['txn_type'])){
    $filter_sql .= " AND transaction_type = ?";
    $params[] = $_GET['txn_type'];
    $types .= "s";
}

if(!empty($_GET['amount'])){
    $filter_sql .= " AND amount = ?";
    $params[] = (float)$_GET['amount'];
    $types .= "d";
}

if(!empty($_GET['from_date'])){
    $from = DateTime::createFromFormat('d-m-Y', $_GET['from_date']);
    if(!$from) {
        // support Y-m-d fallback
        $from = DateTime::createFromFormat('Y-m-d', $_GET['from_date']);
    }
    if($from){
        $filter_sql .= " AND DATE(created_at) >= ?";
        $params[] = $from->format('Y-m-d');
        $types .= "s";
    }
}

if(!empty($_GET['to_date'])){
    $to = DateTime::createFromFormat('d-m-Y', $_GET['to_date']);
    if(!$to) {
        // support Y-m-d fallback
        $to = DateTime::createFromFormat('Y-m-d', $_GET['to_date']);
    }
    if($to){
        $filter_sql .= " AND DATE(created_at) <= ?";
        $params[] = $to->format('Y-m-d');
        $types .= "s";
    }
}

// 1. Get Total Count
$count_query = "SELECT COUNT(*) as total FROM transactions" . $filter_sql;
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
$query = "SELECT id, created_at, amount, gst, total, transaction_type FROM transactions" . $filter_sql . " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);

// Append limit and offset to parameters
$paginated_params = array_merge($params, [$limit, $offset]);
$paginated_types = $types . "ii";

$stmt->bind_param($paginated_types, ...$paginated_params);
$stmt->execute();
$data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    "status" => "success",
    "data" => $data,
    "pagination" => [
        "current_page" => $page,
        "per_page" => $limit,
        "total_records" => (int)$total_records,
        "total_pages" => $total_pages
    ]
]);
exit;
