    </div> <!-- /#admin-main-content -->
  </div> <!-- /.app-main -->
</div> <!-- /.app-shell -->

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
  if (window.lucide) lucide.createIcons();
  const sidebar = document.getElementById('adminSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggle = document.getElementById('adminMenuToggle');

  function setDrawerOpen(open) {
    if (!sidebar || !backdrop) return;
    sidebar.classList.toggle('mobile-open', open);
    backdrop.classList.toggle('show', open);
    if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  if (toggle) {
    toggle.addEventListener('click', () => setDrawerOpen(!sidebar.classList.contains('mobile-open')));
  }
  if (backdrop) {
    backdrop.addEventListener('click', () => setDrawerOpen(false));
  }
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') setDrawerOpen(false);
  });
});
</script>
</body>
</html>