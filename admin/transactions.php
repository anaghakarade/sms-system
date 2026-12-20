<?php
session_start();
require_once __DIR__ . "/../config/db.php";

use App\Repositories\UserRepository;
use App\Repositories\TransactionRepository;

// ── Auth guard ───────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit;
}

$userRepo  = new UserRepository($conn);
$adminUser = $userRepo->findById((int)$_SESSION['user_id']);
if (!$adminUser || $adminUser['role'] !== 'admin') {
    header("Location: ../public/dashboard.php");
    exit;
}

// ── Fetch all transactions via repository ─────────────────────────────────────
$txRepo = new TransactionRepository($conn);
$txList = $txRepo->allWithUser();

$page_title = "Global Transactions";
include "includes/header.php";
?>


<div class="data-card p-0">
  <div class="p-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--border-color) !important;">
    <h5 class="mb-0 font-weight-bold">System Transactions Log</h5>
  </div>
  
  <div class="table-responsive">
    <table class="table table-borderless mb-0">
      <thead>
        <tr>
          <th>Transaction ID</th>
          <th>User Email</th>
          <th>Type</th>
          <th>Amount</th>
          <th>GST</th>
          <th>Total</th>
          <th>Date & Time</th>
          <th>Reference / Payment ID</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($txList)): ?>
          <?php foreach($txList as $row): ?>
          <tr>
            <td class="text-muted">#TXN<?= $row['id'] ?></td>
            <td class="font-weight-bold"><?= htmlspecialchars($row['email']) ?></td>
            <td>
              <span class="badge <?= ($row['transaction_type'] == 'recharge') ? 'badge-success' : 'badge-warning'; ?>">
                <?= ucfirst(htmlspecialchars($row['transaction_type'])) ?>
              </span>
            </td>
            <td>₹<?= number_format($row['amount'], 2) ?></td>
            <td>₹<?= number_format($row['gst'], 2) ?></td>
            <td class="font-weight-bold">₹<?= number_format($row['total'], 2) ?></td>
            <td class="text-muted"><?= date("d M Y H:i", strtotime($row['created_at'])) ?></td>
            <td>
              <?php if (!empty($row['reference_id'])): ?>
                <code class="text-info" style="font-size: 0.85rem;"><?= htmlspecialchars($row['reference_id']) ?></code>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" class="text-center text-muted py-4">No transactions found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include "includes/footer.php"; ?>