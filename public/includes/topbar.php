<?php
$topbar_email = isset($user['email']) ? (string)$user['email'] : 'User';
$topbar_name = explode('@', $topbar_email)[0];
$topbar_initial = strtoupper(substr($topbar_name, 0, 1)) ?: 'U';
$topbar_role = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'Admin Account' : 'Standard Account';
?>
<header class="topbar">
  <div class="d-flex align-items-center gap-3 min-w-0">
    <button type="button" class="mobile-menu-btn d-lg-none" id="mobileMenuToggle" aria-label="Toggle navigation menu" aria-controls="appSidebar" aria-expanded="false">
      <i data-lucide="menu" aria-hidden="true"></i>
    </button>
    <div class="min-w-0">
      <h5 class="topbar-title text-truncate"><?= isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard' ?></h5>
      <?php if (isset($page_subtitle)): ?>
        <p class="topbar-subtitle text-truncate"><?= htmlspecialchars($page_subtitle) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <div class="d-flex align-items-center gap-3">
    <?php if (isset($user['balance'])): ?>
      <a href="wallet.php" class="balance-badge text-decoration-none d-none d-sm-inline-flex" title="Current Wallet Balance">
        <i data-lucide="wallet" aria-hidden="true"></i>
        <span>₹<span id="topbar-balance"><?= number_format((float)$user['balance'], 2) ?></span></span>
      </a>
    <?php endif; ?>

    <div class="dropdown">
      <button type="button" class="btn btn-link p-0 text-decoration-none d-flex align-items-center gap-2 border-0" data-bs-toggle="dropdown" aria-expanded="false" aria-label="User account menu">
        <span class="topbar-avatar" aria-hidden="true"><?= htmlspecialchars($topbar_initial) ?></span>
        <span class="d-none d-md-flex flex-column align-items-start text-start">
          <span style="font-size: 0.85rem; font-weight: 600; line-height: 1.2; color: var(--text-primary);"><?= htmlspecialchars($topbar_name) ?></span>
          <span style="font-size: 0.72rem; color: var(--text-secondary);"><?= htmlspecialchars($topbar_role) ?></span>
        </span>
        <i data-lucide="chevron-down" class="d-none d-md-inline" style="width: 15px; height: 15px; color: var(--text-secondary);" aria-hidden="true"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end">
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="wallet.php">
            <i data-lucide="wallet" aria-hidden="true"></i> Wallet
          </a>
        </li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="reports.php">
            <i data-lucide="chart-no-axes-combined" aria-hidden="true"></i> Reports
          </a>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="logout.php" data-no-spa="true">
            <i data-lucide="log-out" aria-hidden="true"></i> Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</header>