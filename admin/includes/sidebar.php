<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar d-none d-md-flex flex-column">

  <div class="sidebar-logo">
    <i class="bi bi-envelope-paper-fill"></i>
    SMSFlow
    <span class="sidebar-badge">Admin</span>
  </div>

  <div class="nav-section">Overview</div>
  <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
    <i class="bi bi-speedometer2"></i> Dashboard
  </a>

  <div class="nav-section">Management</div>
  <a href="users.php" class="<?= $current_page === 'users.php' ? 'active' : '' ?>">
    <i class="bi bi-people-fill"></i> Users
  </a>
  <a href="pricing.php" class="<?= $current_page === 'pricing.php' ? 'active' : '' ?>">
    <i class="bi bi-currency-rupee"></i> Pricing Slabs
  </a>
  <a href="transactions.php" class="<?= $current_page === 'transactions.php' ? 'active' : '' ?>">
    <i class="bi bi-receipt"></i> Transactions
  </a>

  <div class="nav-section">System</div>
  <a href="system_logs.php" class="<?= $current_page === 'system_logs.php' ? 'active' : '' ?>">
    <i class="bi bi-terminal-fill"></i> System Logs
  </a>
  <a href="settings.php" class="<?= $current_page === 'settings.php' ? 'active' : '' ?>">
    <i class="bi bi-gear-fill"></i> Settings
  </a>

  <div class="mt-auto pt-4" style="border-top: 1px solid var(--border-color);">
    <a href="logout.php" style="color: var(--danger);">
      <i class="bi bi-box-arrow-right"></i> Logout
    </a>
  </div>
</aside>
