<?php
session_start();
require_once "../config/db.php";

if(!isset($_SESSION['user_id'])){
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Prepare query with filters
$query = "SELECT id, created_at, amount, gst, total, transaction_type FROM transactions WHERE user_id = ?";
$params = [$user_id];
$types = "i";

if(!empty($_GET['txn_id'])){
    $query .= " AND id = ?";
    $params[] = (int)$_GET['txn_id'];
    $types .= "i";
}

if(!empty($_GET['txn_type'])){
    $query .= " AND transaction_type = ?";
    $params[] = $_GET['txn_type'];
    $types .= "s";
}

if(!empty($_GET['amount'])){
    $query .= " AND amount = ?";
    $params[] = (float)$_GET['amount'];
    $types .= "d";
}

if(!empty($_GET['from_date'])){
    $from = DateTime::createFromFormat('d-m-Y', $_GET['from_date']);
    if($from){
        $query .= " AND DATE(created_at) >= ?";
        $params[] = $from->format('Y-m-d');
        $types .= "s";
    }
}

if(!empty($_GET['to_date'])){
    $to = DateTime::createFromFormat('d-m-Y', $_GET['to_date']);
    if($to){
        $query .= " AND DATE(created_at) <= ?";
        $params[] = $to->format('Y-m-d');
        $types .= "s";
    }
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode($data);
