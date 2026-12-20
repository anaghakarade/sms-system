<?php
session_start();
require_once __DIR__ . "/../config/db.php";

use App\Repositories\UserRepository;
use App\Repositories\PricingRepository;
use App\Repositories\SmsRepository;

// ── Auth guard ───────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit;
}

$userRepo = new UserRepository($conn);
$adminUser = $userRepo->findById((int)$_SESSION['user_id']);
if (!$adminUser || $adminUser['role'] !== 'admin') {
    header("Location: ../public/dashboard.php");
    exit;
}

// ── Admin Stats via repositories ──────────────────────────────────────────────
$pricingRepo = new PricingRepository($conn);
$smsRepo     = new SmsRepository($conn);

$totalUsers   = $userRepo->countUsers();
$totalBalance = $userRepo->totalBalance();
$totalSlabs   = count($pricingRepo->all());
$totalSms     = $smsRepo->countSent();

$page_title = "Admin Dashboard";
include "includes/header.php";
?>


<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background: rgba(56, 189, 248, 0.1); color: var(--accent);">
        <i class="bi bi-people-fill"></i>
      </div>
      <div class="stat-label">Total Users</div>
      <div class="stat-value gradient-text"><?= $totalUsers ?></div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--success);">
        <i class="bi bi-wallet2"></i>
      </div>
      <div class="stat-label">Total User Balance</div>
      <div class="stat-value text-success">₹<?= number_format($totalBalance, 2) ?></div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);">
        <i class="bi bi-tags-fill"></i>
      </div>
      <div class="stat-label">Active Slabs</div>
      <div class="stat-value text-info"><?= $totalSlabs ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-12">
    <div class="data-card">
      <h5 class="mb-4 font-weight-bold">System Status</h5>
      <p class="text-muted">Welcome to the SMSFlow Administration dashboard. Use the sidebar to navigate to pricing rules, manage registered users, analyze global transactions, and inspect logs.</p>
    </div>
  </div>
</div>

<?php include "includes/footer.php"; ?>