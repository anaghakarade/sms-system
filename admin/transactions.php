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

$tx = $conn->query("
SELECT t.*, u.email 
FROM transactions t
JOIN users u ON u.id = t.user_id
ORDER BY t.created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin | Transactions</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#0f172a;color:white;">
<div class="container py-5">
<h3 class="mb-4">🧾 Wallet Transactions</h3>

<table class="table table-dark table-bordered">
<tr>
<th>User</th>
<th>Amount</th>
<th>GST</th>
<th>Total</th>
<th>Date</th>
</tr>

<?php if ($tx->num_rows > 0): ?>
  <?php while($row = $tx->fetch_assoc()): ?>
  <tr>
  <td><?= htmlspecialchars($row['email']) ?></td>
  <td>₹<?= number_format($row['amount'], 2) ?></td>
  <td>₹<?= number_format($row['gst'], 2) ?></td>
  <td>₹<?= number_format($row['total'], 2) ?></td>
  <td><?= $row['created_at'] ?></td>
  </tr>
  <?php endwhile; ?>
<?php else: ?>
  <tr>
  <td colspan="5" class="text-center text-muted">No transactions found.</td>
  </tr>
<?php endif; ?>

</table>
</div>
</body>
</html>