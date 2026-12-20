<?php
session_start();
require_once __DIR__ . "/../config/db.php";

use App\Repositories\UserRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SystemLogRepository;
use App\Services\WalletService;
use App\Services\PricingService;
use App\Repositories\PricingRepository;
use App\Controllers\AdminController;

// ── Auth guard ───────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
  header("Location: ../public/login.php");
  exit;
}

$userRepo = new UserRepository($conn);
$adminUser = $userRepo->findById((int) $_SESSION['user_id']);
if (!$adminUser || $adminUser['role'] !== 'admin') {
  header("Location: ../public/dashboard.php");
  exit;
}

$message = "";
$message_type = "";

// ── Bootstrap AdminController ────────────────────────────────────────────────
$transactionRepo = new TransactionRepository($conn);
$settingsRepo = new SettingsRepository($conn);
$sysLogRepo = new SystemLogRepository($conn);
$pricingRepo = new PricingRepository($conn);

$walletService = new WalletService($conn, $userRepo, $transactionRepo, $settingsRepo, $sysLogRepo);
$pricingService = new PricingService($pricingRepo, $sysLogRepo);
$adminCtrl = new AdminController($walletService, $pricingService, $settingsRepo, $sysLogRepo);

// ── Handle Balance Adjustment ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_balance'])) {
  // Map form field names to what AdminController expects
  $_POST['user_id'] = $_POST['target_user_id'] ?? 0;
  $_POST['adjustment_type'] = $_POST['adj_type'] ?? '';
  $_POST['note'] = $_POST['reason'] ?? '';

  $result = $adminCtrl->handleBalanceAdjust((int) $_SESSION['user_id'], $_POST);
  $message = $result['message'];
  $message_type = $result['success'] ? 'success' : 'danger';
}

// ── Fetch users for display ───────────────────────────────────────────────────
$stmt = $conn->query("
    SELECT u.id, u.email, u.balance, u.role,
    (SELECT COUNT(*) FROM sms_logs s WHERE s.user_id=u.id) as total_sms
    FROM users u
");

$page_title = "Users Management";
include "includes/header.php";
?>


<?php if ($message): ?>
  <div class="alert alert-<?= $message_type ?> alert-dismissible fade show mb-4" role="alert">
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<div class="data-card p-0">
  <div class="p-4 border-bottom d-flex justify-content-between align-items-center"
    style="border-color: var(--border-color) !important;">
    <h5 class="mb-0 font-weight-bold">Registered Users</h5>
  </div>

  <div class="table-responsive">
    <table class="table table-borderless mb-0">
      <thead>
        <tr>
          <th>User ID</th>
          <th>Email Address</th>
          <th>Role</th>
          <th>Current Balance</th>
          <th>Total SMS Sent</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($stmt->num_rows > 0): ?>
          <?php while ($row = $stmt->fetch_assoc()): ?>
            <tr>
              <td class="text-muted">#USR<?= $row['id'] ?></td>
              <td class="font-weight-bold"><?= htmlspecialchars($row['email']) ?></td>
              <td>
                <span class="badge <?= $row['role'] === 'admin' ? 'badge-admin' : 'badge-info' ?>">
                    <?= htmlspecialchars($row['role']) ?>
                </span>
              </td>
              <td class="text-success font-weight-bold">₹<?= number_format($row['balance'], 2) ?></td>
              <td><?= $row['total_sms'] ?> msgs</td>
              <td>
                  <?php if ($row['role'] !== 'admin'): ?>
                  <button type="button" class="btn btn-primary btn-sm px-3"
                    onclick="openBalanceModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['email']) ?>', <?= $row['balance'] ?>)">
                    <i class="bi bi-pencil-square"></i> Adjust Balance
                  </button>
                  <?php else: ?>
                  <span class="text-muted">System Protected</span>
                  <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">No users found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Balance Adjustment Modal -->
<div class="modal fade" id="balanceModal" tabindex="-1" aria-labelledby="balanceModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title font-weight-bold" id="balanceModalLabel">Adjust User Wallet Balance</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">
        <div class="modal-body">
          <input type="hidden" name="adjust_balance" value="1">
          <input type="hidden" name="target_user_id" id="modal_user_id">


          <div class="mb-3">
            <label class="form-label">User Email</label>
            <input type="text" class="form-control" id="modal_user_email" readonly>
          </div>

          <div class="mb-3">
            <label class="form-label">Current Balance</label>
            <input type="text" class="form-control" id="modal_current_balance" readonly>
          </div>

          <div class="mb-3">
            <label class="form-label">Action</label>
            <select class="form-select" name="adj_type" required>
              <option value="credit">Credit Balance (+)</option>
              <option value="debit">Debit Balance (-)</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Amount (₹)</label>
            <input type="number" step="0.01" min="0.01" class="form-control" name="amount" placeholder="Enter amount"
              required>
          </div>

          <div class="mb-3">
            <label class="form-label">Reason / Reference Description</label>
            <input type="text" class="form-control" name="reason" placeholder="e.g. Service refund, manual adjustment"
              required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  function openBalanceModal(userId, email, balance) {
    document.getElementById('modal_user_id').value = userId;
    document.getElementById('modal_user_email').value = email;
    document.getElementById('modal_current_balance').value = "₹" + parseFloat(balance).toFixed(2);

    const balanceModal = new bootstrap.Modal(document.getElementById('balanceModal'));
    balanceModal.show();
  }
</script>

<?php include "includes/footer.php"; ?>