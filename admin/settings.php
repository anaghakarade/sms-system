<?php
session_start();
require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit;
}

$stmt_check = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt_check->bind_param("i", $_SESSION['user_id']);
$stmt_check->execute();
$admin_check = $stmt_check->get_result()->fetch_assoc();

if (!$admin_check || $admin_check['role'] !== 'admin') {
    header("Location: ../public/dashboard.php");
    exit;
}

if ($_POST) {
    $gst = (float) $_POST['gst'];
    $stmt = $conn->prepare("UPDATE settings SET gst_percent = ? WHERE id = 1");
    $stmt->bind_param("d", $gst);
    $stmt->execute();
}

$settings = $conn->query("SELECT * FROM settings WHERE id=1")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin | Settings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#0f172a;color:white;">
<div class="container py-5">
<h3>⚙️ System Settings</h3>

<form method="POST" class="mt-4">
<label>GST Percentage</label>
<input type="number" name="gst" class="form-control w-25" value="<?= $settings['gst_percent'] ?>">
<button class="btn btn-primary mt-3">Update</button>
</form>

</div>
</body>
</html>