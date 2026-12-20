<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar" id="appSidebar" aria-label="Main navigation">
  <a href="dashboard.php" class="sidebar-logo">
    <span class="sidebar-logo-mark" aria-hidden="true">
      <i data-lucide="message-circle"></i>
    </span>
    <span>SMSFlow</span>
  </a>

  <nav class="flex-grow-1">
    <div class="nav-section">Overview</div>
    <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
      <i data-lucide="layout-dashboard" aria-hidden="true"></i> Dashboard
    </a>

    <div class="nav-section">Messaging</div>
    <a href="send-sms.php" class="<?= $current_page === 'send-sms.php' ? 'active' : '' ?>">
      <i data-lucide="send" aria-hidden="true"></i> Send SMS
    </a>
    <a href="reports.php" class="<?= $current_page === 'reports.php' ? 'active' : '' ?>">
      <i data-lucide="chart-no-axes-combined" aria-hidden="true"></i> Delivery Reports
    </a>

    <div class="nav-section">Account</div>
    <a href="wallet.php" class="<?= $current_page === 'wallet.php' ? 'active' : '' ?>">
      <i data-lucide="wallet" aria-hidden="true"></i> Wallet
    </a>
    <a href="transactions.php" class="<?= $current_page === 'transactions.php' ? 'active' : '' ?>">
      <i data-lucide="receipt" aria-hidden="true"></i> Transactions
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" data-no-spa="true" class="sidebar-logout">
      <i data-lucide="log-out" aria-hidden="true"></i> Logout
    </a>
  </div>
</aside>