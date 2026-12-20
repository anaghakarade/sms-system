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
    header("Location: ../public/login.php");
    exit;
}

$userRepo  = new UserRepository($conn);
$adminUser = $userRepo->findById((int)$_SESSION['user_id']);
if (!$adminUser || $adminUser['role'] !== 'admin') {
    header("Location: ../public/dashboard.php");
    exit;
}

$message      = "";
$message_type = "";

// ── Bootstrap AdminController ────────────────────────────────────────────────
$transactionRepo = new TransactionRepository($conn);
$settingsRepo    = new SettingsRepository($conn);
$sysLogRepo      = new SystemLogRepository($conn);
$pricingRepo     = new PricingRepository($conn);

$walletService  = new WalletService($conn, $userRepo, $transactionRepo, $settingsRepo, $sysLogRepo);
$pricingService = new PricingService($pricingRepo, $sysLogRepo);
$adminCtrl      = new AdminController($walletService, $pricingService, $settingsRepo, $sysLogRepo);

// ── Handle settings save ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result       = $adminCtrl->handleSaveSettings((int)$_SESSION['user_id'], $_POST);
    $message      = $result['message'];
    $message_type = $result['success'] ? 'success' : 'danger';
}

$settings = $conn->query("SELECT * FROM settings WHERE id=1")->fetch_assoc();
$page_title = "System Settings";
include "includes/header.php";
?>


<?php if ($message): ?>
  <div class="alert alert-<?= $message_type ?> alert-dismissible fade show mb-4" role="alert">
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="data-card">
      <h5 class="mb-4 font-weight-bold">Tax & Billing Configuration</h5>
      <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">
        <div class="mb-4">

          <label class="form-label">GST Percentage (%)</label>
          <div class="input-group">
            <input type="number" step="0.01" min="0" max="100" name="gst" class="form-control" value="<?= htmlspecialchars($settings['gst_percent'] ?? '18') ?>" required>
            <span class="input-group-text" style="background: rgba(0,0,0,0.3); border-color: var(--border-color); color: var(--text-muted);">%</span>
          </div>
          <small class="text-muted mt-2 d-block">This percentage will be automatically applied as tax on all wallet recharge transactions.</small>
        </div>

        <button type="submit" class="btn btn-primary px-5 py-2">
          <i class="bi bi-save"></i> Save Settings
        </button>
      </form>
    </div>
  </div>
  
  <div class="col-lg-6">
    <div class="data-card">
      <h5 class="mb-3 font-weight-bold">System Info</h5>
      <ul class="list-unstyled mb-0">
        <li class="mb-2 d-flex justify-content-between">
          <span class="text-muted">PHP Version:</span>
          <span class="font-weight-bold"><?= phpversion() ?></span>
        </li>
        <li class="mb-2 d-flex justify-content-between">
          <span class="text-muted">Database Engine:</span>
          <span class="font-weight-bold">MySQL (via MySQLi)</span>
        </li>
        <li class="mb-2 d-flex justify-content-between">
          <span class="text-muted">Timezone:</span>
          <span class="font-weight-bold"><?= date_default_timezone_get() ?></span>
        </li>
        <li class="d-flex justify-content-between">
          <span class="text-muted">System Time:</span>
          <span class="font-weight-bold"><?= date("Y-m-d H:i:s") ?></span>
        </li>
      </ul>
    </div>
  </div>
</div>

<?php include "includes/footer.php"; ?>