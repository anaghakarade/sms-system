<?php
session_start();
require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit;
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || $user['role'] !== 'admin') {
    header("Location: ../public/dashboard.php");
    exit;
}

/* =========================
   FETCH ADMIN STATS
========================= */

$totalUsers = 0;
$totalBalance = 0;
$totalSlabs = 0;

// Total Users
$res = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='user'");
if ($res) {
    $row = $res->fetch_assoc();
    $totalUsers = $row['c'] ?? 0;
}

// Total Wallet Balance
$res = $conn->query("SELECT SUM(balance) as b FROM users");
if ($res) {
    $row = $res->fetch_assoc();
    $totalBalance = $row['b'] ?? 0;
}

// Total Pricing Slabs
$res = $conn->query("SELECT COUNT(*) as s FROM pricing_slabs");
if ($res) {
    $row = $res->fetch_assoc();
    $totalSlabs = $row['s'] ?? 0;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin Panel | SMSFlow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { background:#0f172a; color:#e5e7eb; font-family:Segoe UI; }
.sidebar { background:#020617; min-height:100vh; padding:20px; }
.sidebar a {
    color:#cbd5f5;
    text-decoration:none;
    display:block;
    padding:10px 14px;
    border-radius:10px;
    margin-bottom:6px;
}
.sidebar a:hover, .sidebar a.active {
    background:linear-gradient(135deg,#38bdf8,#6366f1);
    color:white;
}
.card-box {
    background:#020617;
    padding:20px;
    border-radius:16px;
    border:1px solid #1e293b;
}
</style>
</head>

<body>
<div class="container-fluid">
<div class="row">

<!-- Sidebar -->
<div class="col-md-2 sidebar">
<h4 class="text-white mb-4">⚙ Admin Panel</h4>

<a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a>
<a href="pricing.php"><i class="bi bi-currency-rupee"></i> Pricing Slabs</a>
<a href="users.php"><i class="bi bi-people"></i> Users</a>
<a href="transactions.php"><i class="bi bi-receipt"></i> Transactions</a>
<a href="settings.php"><i class="bi bi-gear"></i> Settings</a>
<a href="logout.php" class="mt-4"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<!-- Main -->
<div class="col-md-10 p-4">

<h4 class="mb-4">Dashboard Overview</h4>

<div class="row g-4">

<div class="col-md-4">
<div class="card-box">
<h6>Total Users</h6>
<h3><?= $totalUsers ?></h3>
</div>
</div>

<div class="col-md-4">
<div class="card-box">
<h6>Total Wallet Balance</h6>
<h3>₹<?= number_format($totalBalance,2) ?></h3>
</div>
</div>

<div class="col-md-4">
<div class="card-box">
<h6>Total Pricing Slabs</h6>
<h3><?= $totalSlabs ?></h3>
</div>
</div>

</div>

</div>
</div>
</div>
</body>
</html>