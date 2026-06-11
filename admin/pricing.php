<?php
session_start();
require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit;
}

// Add slab
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $min = $_POST['min_amount'];
    $max = $_POST['max_amount'];
    $cost = $_POST['sms_cost'];
    $validity = $_POST['validity_days'];

    $stmt = $conn->prepare("INSERT INTO pricing_slabs (min_amount, max_amount, sms_cost, validity_days) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("dddi", $min, $max, $cost, $validity);
    $stmt->execute();
}

// Delete slab
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM pricing_slabs WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

$slabs = $conn->query("SELECT * FROM pricing_slabs ORDER BY min_amount ASC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin | Pricing Slabs</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#0f172a;color:white;">

<div class="container py-5">
<h3 class="mb-4">💰 Pricing Slabs</h3>

<div class="card p-4 mb-4 bg-dark text-white">
<form method="POST">
<div class="row">
<div class="col-md-3">
<input type="number" step="0.01" name="min_amount" class="form-control" placeholder="Min Amount" required>
</div>
<div class="col-md-3">
<input type="number" step="0.01" name="max_amount" class="form-control" placeholder="Max Amount" required>
</div>
<div class="col-md-2">
<input type="number" step="0.01" name="sms_cost" class="form-control" placeholder="SMS Cost" required>
</div>
<div class="col-md-2">
<input type="number" name="validity_days" class="form-control" placeholder="Validity Days" required>
</div>
<div class="col-md-2">
<button class="btn btn-primary w-100">Add Slab</button>
</div>
</div>
</form>
</div>

<table class="table table-dark table-bordered">
<tr>
<th>Range</th>
<th>Cost per SMS</th>
<th>Validity</th>
<th>Action</th>
</tr>

<?php if ($slabs->num_rows > 0): ?>
  <?php while($row = $slabs->fetch_assoc()): ?>
  <tr>
  <td>₹<?= number_format($row['min_amount'], 2) ?> - ₹<?= number_format($row['max_amount'], 2) ?></td>
  <td>₹<?= number_format($row['sms_cost'], 2) ?></td>
  <td><?= $row['validity_days'] ?> Days</td>
  <td><a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm">Delete</a></td>
  </tr>
  <?php endwhile; ?>
<?php else: ?>
  <tr>
  <td colspan="4" class="text-center text-muted">No pricing slabs found. Add one above.</td>
  </tr>
<?php endif; ?>
</table>

</div>
</body>
</html>