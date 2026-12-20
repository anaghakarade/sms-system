<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once "../config/db.php";

// 🔐 Auth guard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
  header("Location: login.php");
  exit;
}

$user_id = (int) $_SESSION['user_id'];

// -------------------- USER DATA --------------------
$stmt = $conn->prepare("SELECT email, balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
  session_destroy();
  header("Location: login.php");
  exit;
}

// -------------------- STATS (SECURE) --------------------
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM sms_logs WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_sms = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM sms_logs WHERE user_id = ? AND status='delivered'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$delivered = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM sms_logs WHERE user_id = ? AND status='failed'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$failed = $stmt->get_result()->fetch_assoc()['total'];

$delivery_rate = $total_sms > 0 ? round(($delivered / $total_sms) * 100, 1) : 0;

// -------------------- RECENT SMS --------------------
$stmt = $conn->prepare("SELECT phone, status, created_at 
                        FROM sms_logs 
                        WHERE user_id = ? 
                        ORDER BY created_at DESC 
                        LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_sms = $stmt->get_result();

// -------------------- CHART DATA --------------------
$stmt = $conn->prepare("
    SELECT DATE(created_at) as day, COUNT(*) as total
    FROM sms_logs
    WHERE user_id = ?
    AND created_at >= CURDATE() - INTERVAL 6 DAY
    GROUP BY day
    ORDER BY day
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$chart_query = $stmt->get_result();

$labels = [];
$data = [];

while ($row = $chart_query->fetch_assoc()) {
  $labels[] = date("D", strtotime($row['day']));
  $data[] = $row['total'];
}
?>
<?php
$page_title = "Dashboard";
include "includes/header.php";
?>

<div class="row g-4 mb-4">
  <div class="col-md-3">
    <div class="stat-card">
      <div class="stat-label">Total SMS Sent</div>
      <div class="stat-value gradient-text"><?= $total_sms ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card">
      <div class="stat-label">Delivered</div>
      <div class="stat-value text-success"><?= $delivered ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card">
      <div class="stat-label">Failed</div>
      <div class="stat-value text-danger"><?= $failed ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card">
      <div class="stat-label">Delivery Rate</div>
      <div class="stat-value text-info"><?= $delivery_rate ?>%</div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Chart -->
  <div class="col-md-7">
    <div class="data-card">
      <h6 class="mb-4 font-weight-bold">SMS Traffic (Last 7 Days)</h6>
      <canvas id="smsChart" height="140"></canvas>
    </div>
  </div>

  <!-- Recent Messages -->
  <div class="col-md-5">
    <div class="data-card p-0">
      <div class="p-4 border-bottom" style="border-color: var(--border-color) !important;">
        <h6 class="mb-0 font-weight-bold">Recent Messages</h6>
      </div>
      <div class="table-responsive">
        <table class="table table-borderless mb-0">
          <thead>
            <tr>
              <th>Number</th>
              <th>Status</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($recent_sms->num_rows > 0): ?>
              <?php while ($row = $recent_sms->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars($row['phone']) ?></td>
                  <td>
                    <span class="badge <?= $row['status'] === 'delivered' ? 'badge-success' : 'badge-danger' ?>">
                        <?= ucfirst($row['status']) ?>
                    </span>
                  </td>
                  <td class="text-muted" style="font-size:0.85rem;"><?= date("d M H:i", strtotime($row['created_at'])) ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="3" class="text-center text-muted py-4">No recent messages</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  (function () {
    const canvas = document.getElementById('smsChart');
    if (!canvas) return; // safeguard for SPA transitions

    // Clean up previous chart instance if it exists on this canvas
    if (window.smsChartInstance) {
      window.smsChartInstance.destroy();
    }

    const ctx = canvas.getContext('2d');
    window.smsChartInstance = new Chart(ctx, {
      type: 'line',
      data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
          label: 'SMS Sent',
          data: <?= json_encode($data) ?>,
          tension: 0.4,
          fill: true,
          borderWidth: 2,
          backgroundColor: 'rgba(99,102,241,0.15)',
          borderColor: '#6366f1',
          pointBackgroundColor: '#38bdf8'
        }]
      },
      options: {
        plugins: {
          legend: { display: false }
        },
        scales: {
          x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
          y: { grid: { color: 'rgba(30,41,59,0.5)' }, ticks: { color: '#94a3b8' } }
        }
      }
    });
  })();
</script>

<?php include "includes/footer.php"; ?>