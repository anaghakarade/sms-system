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
$admin_check = $stmt->get_result()->fetch_assoc();

if (!$admin_check || $admin_check['role'] !== 'admin') {
    header("Location: ../public/dashboard.php");
    exit;
}

$stmt = $conn->query("
SELECT u.id, u.email, u.balance, u.role,
(SELECT COUNT(*) FROM sms_logs s WHERE s.user_id=u.id) as total_sms
FROM users u
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin | Users</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#0f172a;color:white;">
<div class="container py-5">
<h3 class="mb-4">👥 Users Management</h3>

<table class="table table-dark table-bordered">
<tr>
<th>Email</th>
<th>Balance</th>
<th>Role</th>
<th>Total SMS</th>
</tr>

<?php if ($stmt->num_rows > 0): ?>
  <?php while($row = $stmt->fetch_assoc()): ?>
  <tr>
  <td><?= htmlspecialchars($row['email']) ?></td>
  <td>₹<?= number_format($row['balance'], 2) ?></td>
  <td><?= htmlspecialchars($row['role']) ?></td>
  <td><?= $row['total_sms'] ?></td>
  </tr>
  <?php endwhile; ?>
<?php else: ?>
  <tr>
  <td colspan="4" class="text-center text-muted">No users found.</td>
  </tr>
<?php endif; ?>

</table>
</div>
</body>
</html>