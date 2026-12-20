<?php
session_start();
require_once __DIR__ . "/../config/db.php";

use App\Repositories\UserRepository;
use App\Repositories\SystemLogRepository;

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

// ── Fetch logs via repository ─────────────────────────────────────────────────
$sysLogRepo = new SystemLogRepository($conn);
['data' => $logs, 'total' => $totalLogs] = $sysLogRepo->paginated('', 1, 100);

$page_title = "System Logs";
include "includes/header.php";
?>


<div class="data-card p-0">
  <div class="p-4 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--border-color) !important;">
    <h5 class="mb-0 font-weight-bold">System Logs (Last 100 Entries)</h5>
  </div>
  
  <div class="table-responsive">
    <table class="table table-borderless mb-0">
      <thead>
        <tr>
          <th>Log ID</th>
          <th>Type</th>
          <th>Message</th>
          <th>Timestamp</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($logs)): ?>
          <?php foreach($logs as $row): ?>
            <?php
              $badge = 'badge-info';
              if (strpos($row['type'], 'error') !== false || strpos($row['type'], 'fraud') !== false || strpos($row['type'], 'fail') !== false) {
                  $badge = 'badge-danger';
              } elseif (strpos($row['type'], 'success') !== false || strpos($row['type'], 'credit') !== false) {
                  $badge = 'badge-success';
              } elseif (strpos($row['type'], 'action') !== false) {
                  $badge = 'badge-warning';
              }
            ?>
          <tr>
            <td class="text-muted">#LOG<?= $row['id'] ?></td>
            <td>
              <span class="badge <?= $badge ?>">
                <?= htmlspecialchars($row['type']) ?>
              </span>
            </td>
            <td class="font-monospace" style="font-size: 0.85rem; max-width: 500px; word-break: break-all;">
              <?= htmlspecialchars($row['message']) ?>
            </td>
            <td class="text-muted"><?= date("d M Y H:i:s", strtotime($row['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="4" class="text-center text-muted py-4">No system logs found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include "includes/footer.php"; ?>
