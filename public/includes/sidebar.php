<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="col-md-2 sidebar d-none d-md-flex flex-column">
  <div class="sidebar-logo">
    <i class="bi bi-envelope-paper-fill"></i> SMSFlow
  </div>
  <nav class="flex-grow-1">
    <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a href="send-sms.php" class="<?= $current_page == 'send-sms.php' ? 'active' : '' ?>">
      <i class="bi bi-send-fill"></i> Send SMS
    </a>
    <a href="wallet.php" class="<?= $current_page == 'wallet.php' ? 'active' : '' ?>">
      <i class="bi bi-wallet2"></i> Wallet
    </a>
    <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">
      <i class="bi bi-bar-chart-line-fill"></i> Reports
    </a>
    <a href="transactions.php" class="<?= $current_page == 'transactions.php' ? 'active' : '' ?>">
      <i class="bi bi-file-earmark-text-fill"></i> Transactions
    </a>
  </nav>
  
  <div class="mt-auto pt-4 border-top" style="border-color: var(--border-color) !important;">
    <a href="#" data-no-spa="true">
      <i class="bi bi-gear-fill"></i> Settings
    </a>
    <a href="logout.php" data-no-spa="true" style="color: var(--danger);">
      <i class="bi bi-box-arrow-right"></i> Logout
    </a>
  </div>
</aside>
