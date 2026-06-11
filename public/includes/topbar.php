<div class="topbar d-flex justify-content-between align-items-center">
  <div class="d-flex align-items-center gap-3">
    <!-- Mobile toggle -->
    <i class="bi bi-list d-md-none fs-3 text-white" style="cursor:pointer;" onclick="document.querySelector('.sidebar').classList.toggle('d-none')"></i>
    <div>
      <h5 class="topbar-title"><?= isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard' ?></h5>
      <?php if(isset($page_subtitle)): ?>
        <small class="text-muted" style="font-size:0.8rem;"><?= htmlspecialchars($page_subtitle) ?></small>
      <?php endif; ?>
    </div>
  </div>
  <div class="d-flex align-items-center gap-4">
    <?php if (isset($user['balance'])): ?>
    <div class="balance-badge d-none d-sm-flex" title="Current Balance">
      <i class="bi bi-wallet2"></i> ₹<span id="topbar-balance"><?= number_format($user['balance'], 2) ?></span>
    </div>
    <?php endif; ?>
    
    <div class="dropdown">
      <div class="d-flex align-items-center gap-2" style="cursor:pointer;" data-bs-toggle="dropdown">
        <img src="https://ui-avatars.com/api/?name=<?= isset($user['email']) ? urlencode($user['email']) : 'User' ?>&background=6366f1&color=fff&bold=true" class="rounded-circle shadow-sm" width="40" height="40" style="border: 2px solid var(--border-color);">
        <div class="d-none d-md-block">
          <div style="font-size: 0.85rem; font-weight: 600; line-height: 1.2; color: var(--text-main);"><?= isset($user['email']) ? htmlspecialchars(explode('@', $user['email'])[0]) : 'User' ?></div>
          <div style="font-size: 0.75rem; color: var(--text-muted);">Admin Account</div>
        </div>
      </div>
      <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow" style="background: var(--bg-sidebar); border: 1px solid var(--border-color); border-radius: 12px; margin-top: 10px;">
        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-no-spa="true"><i class="bi bi-person"></i> Profile</a></li>
        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-no-spa="true"><i class="bi bi-gear"></i> Settings</a></li>
        <li><hr class="dropdown-divider" style="border-color: var(--border-color);"></li>
        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" href="logout.php" data-no-spa="true"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</div>
