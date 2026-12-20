<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Administration navigation">
  <a href="dashboard.php" class="sidebar-logo">
    <span class="sidebar-logo-mark" aria-hidden="true">
      <i data-lucide="message-circle"></i>
    </span>
    <span>SMSFlow</span>
    <span class="sidebar-badge">Admin</span>
  </a>

  <nav class="flex-grow-1">
    <div class="nav-section">Overview</div>
    <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
      <i data-lucide="layout-dashboard" aria-hidden="true"></i> Dashboard
    </a>

    <div class="nav-section">Management</div>
    <a href="users.php" class="<?= $current_page === 'users.php' ? 'active' : '' ?>">
      <i data-lucide="user-round" aria-hidden="true"></i> Users
    </a>
    <a href="pricing.php" class="<?= $current_page === 'pricing.php' ? 'active' : '' ?>">
      <i data-lucide="wallet" aria-hidden="true"></i> Pricing Slabs
    </a>
    <a href="transactions.php" class="<?= $current_page === 'transactions.php' ? 'active' : '' ?>">
      <i data-lucide="receipt" aria-hidden="true"></i> Transactions
    </a>

    <div class="nav-section">System</div>
    <a href="system_logs.php" class="<?= $current_page === 'system_logs.php' ? 'active' : '' ?>">
      <i data-lucide="code" aria-hidden="true"></i> System Logs
    </a>
    <a href="settings.php" class="<?= $current_page === 'settings.php' ? 'active' : '' ?>">
      <i data-lucide="settings" aria-hidden="true"></i> Settings
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="sidebar-logout">
      <i data-lucide="log-out" aria-hidden="true"></i> Logout
    </a>
  </div>
</aside>