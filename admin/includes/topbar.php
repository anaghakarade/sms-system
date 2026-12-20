<header class="admin-topbar">
  <div class="d-flex align-items-center gap-3 min-w-0">
    <button type="button" class="mobile-menu-btn d-lg-none" id="adminMenuToggle" aria-label="Toggle admin navigation" aria-controls="adminSidebar" aria-expanded="false">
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
    <span class="admin-badge d-none d-sm-inline-flex">
      <i data-lucide="shield-check" style="width: 14px; height: 14px;" aria-hidden="true"></i> Administrator
    </span>

    <div class="dropdown">
      <button type="button" class="btn btn-link p-0 text-decoration-none d-flex align-items-center gap-2 border-0" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Admin account menu">
        <span class="topbar-avatar" aria-hidden="true">A</span>
        <span class="d-none d-md-flex flex-column align-items-start text-start">
          <span style="font-size: 0.85rem; font-weight: 600; line-height: 1.2; color: var(--text-primary);">Admin</span>
          <span style="font-size: 0.72rem; color: var(--text-secondary);">SMSFlow Console</span>
        </span>
        <i data-lucide="chevron-down" class="d-none d-md-inline" style="width: 15px; height: 15px; color: var(--text-secondary);" aria-hidden="true"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end">
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="../public/dashboard.php">
            <i data-lucide="arrow-left" aria-hidden="true"></i> User Panel
          </a>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="logout.php">
            <i data-lucide="log-out" aria-hidden="true"></i> Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</header>