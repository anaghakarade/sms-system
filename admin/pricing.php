<?php
session_start();
require_once __DIR__ . "/../config/db.php";

use App\Repositories\UserRepository;
use App\Repositories\PricingRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SystemLogRepository;
use App\Services\WalletService;
use App\Services\PricingService;
use App\Controllers\AdminController;

// ── Auth guard ───────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
  header("Location: ../login.php");
  exit;
}

$userRepo = new UserRepository($conn);
$adminUser = $userRepo->findById((int) $_SESSION['user_id']);
if (!$adminUser || $adminUser['role'] !== 'admin') {
  header("Location: ../dashboard.php");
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

// ── Handle slab actions ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['add_slab'])) {
    $result = $adminCtrl->handleAddSlab((int) $_SESSION['user_id'], $_POST);
  } elseif (isset($_POST['edit_slab'])) {
    $result = $adminCtrl->handleEditSlab((int) $_SESSION['user_id'], $_POST);
  } elseif (isset($_POST['delete_slab'])) {
    $result = $adminCtrl->handleDeleteSlab((int) $_SESSION['user_id'], $_POST);
  }

  if (isset($result)) {
    $message = $result['message'];
    $message_type = $result['success'] ? 'success' : 'danger';
  }
}

$slabs = $conn->query("SELECT * FROM pricing_slabs ORDER BY min_amount ASC");
$page_title = "Pricing Slabs";
include "includes/header.php";
?>


<?php if ($message): ?>
  <div class="alert alert-<?= $message_type ?> alert-dismissible fade show mb-4" role="alert">
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<div class="row g-4">
  <!-- Add Slab Form Card -->
  <div class="col-lg-4">
    <div class="data-card">
      <h5 class="mb-4 font-weight-bold">Create Pricing Slab</h5>
      <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">
        <input type="hidden" name="add_slab" value="1">


        <div class="mb-3">
          <label class="form-label">Min Amount (₹)</label>
          <input type="number" step="0.01" name="min_amount" class="form-control" placeholder="e.g. 0.00" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Max Amount (₹)</label>
          <input type="number" step="0.01" name="max_amount" class="form-control" placeholder="e.g. 1000.00" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Cost per SMS (₹)</label>
          <input type="number" step="0.01" name="sms_cost" class="form-control" placeholder="e.g. 0.20" required>
        </div>

        <div class="mb-4">
          <label class="form-label">Validity (Days)</label>
          <input type="number" name="validity_days" class="form-control" placeholder="e.g. 365" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
          <i class="bi bi-plus-circle"></i> Add Slab
        </button>
      </form>
    </div>
  </div>

  <!-- Slabs Table Card -->
  <div class="col-lg-8">
    <div class="data-card p-0">
      <div class="p-4 border-bottom" style="border-color: var(--border-color) !important;">
        <h5 class="mb-0 font-weight-bold">Configure Slab Rules</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-borderless mb-0">
          <thead>
            <tr>
              <th>Wallet Range</th>
              <th>SMS Cost</th>
              <th>Validity</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($slabs->num_rows > 0): ?>
              <?php while ($row = $slabs->fetch_assoc()): ?>
                <tr>
                  <td class="font-weight-bold">₹<?= number_format($row['min_amount'], 2) ?> -
                    ₹<?= number_format($row['max_amount'], 2) ?></td>
                  <td class="text-success font-weight-bold">₹<?= number_format($row['sms_cost'], 2) ?></td>
                  <td><?= $row['validity_days'] ?> Days</td>
                  <td>
                    <div class="d-flex gap-2">
                      <button class="btn btn-success btn-sm px-3"
                        onclick="openEditModal(<?= $row['id'] ?>, <?= $row['min_amount'] ?>, <?= $row['max_amount'] ?>, <?= $row['sms_cost'] ?>, <?= $row['validity_days'] ?>)">
                        <i class="bi bi-pencil-square"></i> Edit
                      </button>
                      <form method="POST" action="pricing.php" style="display:inline;"
                        onsubmit="return confirm('Are you sure you want to delete this slab?')">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">
                        <input type="hidden" name="delete_slab" value="1">
                        <input type="hidden" name="slab_id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm px-3">
                          <i class="bi bi-trash"></i> Delete
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="text-center text-muted py-4">No pricing slabs found. Add one on the left.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Edit Pricing Slab Modal -->
<div class="modal fade" id="editSlabModal" tabindex="-1" aria-labelledby="editSlabModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title font-weight-bold" id="editSlabModalLabel">Edit Pricing Slab</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">
        <div class="modal-body">
          <input type="hidden" name="edit_slab" value="1">

          <input type="hidden" name="slab_id" id="edit_slab_id">

          <div class="mb-3">
            <label class="form-label">Min Amount (₹)</label>
            <input type="number" step="0.01" name="min_amount" id="edit_min_amount" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Max Amount (₹)</label>
            <input type="number" step="0.01" name="max_amount" id="edit_max_amount" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Cost per SMS (₹)</label>
            <input type="number" step="0.01" name="sms_cost" id="edit_sms_cost" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Validity (Days)</label>
            <input type="number" name="validity_days" id="edit_validity_days" class="form-control" required>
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
  function openEditModal(id, min, max, cost, validity) {
    document.getElementById('edit_slab_id').value = id;
    document.getElementById('edit_min_amount').value = min;
    document.getElementById('edit_max_amount').value = max;
    document.getElementById('edit_sms_cost').value = cost;
    document.getElementById('edit_validity_days').value = validity;

    const editModal = new bootstrap.Modal(document.getElementById('editSlabModal'));
    editModal.show();
  }
</script>

<?php include "includes/footer.php"; ?>