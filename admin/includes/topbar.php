<div class="admin-topbar">
  <div class="d-flex align-items-center gap-3">
    <!-- Mobile toggle -->
    <i class="bi bi-list d-md-none fs-3 text-white" style="cursor:pointer;" onclick="document.querySelector('.admin-sidebar').classList.toggle('d-none')"></i>
    <div>
      <h5 class="topbar-title"><?= isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard' ?></h5>
      <?php if(isset($page_subtitle)): ?>
        <small class="text-muted" style="font-size:0.8rem;"><?= htmlspecialchars($page_subtitle) ?></small>
      <?php endif; ?>
    </div>
  </div>
  <div class="d-flex align-items-center gap-4">
    <div class="admin-badge">
      <i class="bi bi-shield-fill-check"></i> System Administrator
    </div>
    
    <div class="dropdown">
      <div class="d-flex align-items-center gap-2" style="cursor:pointer;" data-bs-toggle="dropdown">
        <img src="https://ui-avatars.com/api/?name=Admin&background=ef4444&color=fff&bold=true" class="rounded-circle shadow-sm" width="40" height="40" style="border: 2px solid var(--border-color);">
        <div class="d-none d-md-block">
          <div style="font-size: 0.85rem; font-weight: 600; line-height: 1.2; color: var(--text-main);">Admin</div>
          <div style="font-size: 0.75rem; color: var(--text-muted);">SMSFlow Panel</div>
        </div>
      </div>
      <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow" style="background: var(--bg-sidebar); border: 1px solid var(--border-color); border-radius: 12px; margin-top: 10px;">
        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="../public/dashboard.php"><i class="bi bi-arrow-left-circle"></i> User Panel</a></li>
        <li><hr class="dropdown-divider" style="border-color: var(--border-color);"></li>
        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</div>
