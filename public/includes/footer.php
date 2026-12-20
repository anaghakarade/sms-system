    </div> <!-- /#main-content -->
  </main>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", () => {
  if (window.lucide) lucide.createIcons();
  const mainContent = document.getElementById('main-content');
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const menuToggle = document.getElementById('mobileMenuToggle');

  function setDrawerOpen(open) {
    if (!sidebar || !backdrop) return;
    sidebar.classList.toggle('mobile-open', open);
    backdrop.classList.toggle('show', open);
    if (menuToggle) menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  if (menuToggle) {
    menuToggle.addEventListener('click', () => {
      setDrawerOpen(!sidebar.classList.contains('mobile-open'));
    });
  }
  if (backdrop) {
    backdrop.addEventListener('click', () => setDrawerOpen(false));
  }
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') setDrawerOpen(false);
  });

  document.body.addEventListener("click", e => {
    let link = e.target.closest('a');
    if (link && link.href && link.hostname === window.location.hostname) {
      if (link.hasAttribute('target') || link.href.includes('logout.php') || link.hasAttribute('data-no-spa') || link.getAttribute('href') === '#') {
        return;
      }

      e.preventDefault();
      setDrawerOpen(false);
      const url = link.href;
      if (url === window.location.href) return;

      mainContent.style.opacity = '0.4';

      fetch(url)
        .then(res => {
          if (res.redirected && res.url.includes('login.php')) {
            window.location.href = res.url;
            throw new Error('Redirected');
          }
          return res.text();
        })
        .then(html => {
          const parser = new DOMParser();
          const doc = parser.parseFromString(html, 'text/html');
          document.title = doc.title;

          const newContent = doc.getElementById('main-content');
          if (newContent) {
            mainContent.innerHTML = newContent.innerHTML;
            window.history.pushState({}, doc.title, url);

            const scripts = mainContent.querySelectorAll("script");
            scripts.forEach(oldScript => {
              const newScript = document.createElement("script");
              Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
              if (oldScript.innerHTML) {
                newScript.appendChild(document.createTextNode(oldScript.innerHTML));
              }
              oldScript.parentNode.replaceChild(newScript, oldScript);
            });

            const targetFile = url.split('/').pop().split('?')[0];
            document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
            const newActiveLink = document.querySelector(`.sidebar a[href="${targetFile}"]`);
            if (newActiveLink) newActiveLink.classList.add('active');

            const newTopbarTitle = doc.querySelector('.topbar-title');
            const currentTopbarTitle = document.querySelector('.topbar-title');
            if (newTopbarTitle && currentTopbarTitle) {
              currentTopbarTitle.innerHTML = newTopbarTitle.innerHTML;
            }

            const newSub = doc.querySelector('.topbar-subtitle');
            const curSub = document.querySelector('.topbar-subtitle');
            if (newSub && curSub) {
              curSub.innerHTML = newSub.innerHTML;
            } else if (newSub && !curSub && currentTopbarTitle) {
              currentTopbarTitle.parentElement.appendChild(newSub.cloneNode(true));
            } else if (!newSub && curSub) {
              curSub.remove();
            }

            if (window.lucide) lucide.createIcons();
          } else {
            window.location.href = url;
          }
        })
        .catch(err => {
          if (err.message !== 'Redirected') {
            window.location.href = url;
          }
        })
        .finally(() => {
          mainContent.style.opacity = '1';
        });
    }
  });

  window.addEventListener("popstate", () => {
    window.location.reload();
  });
});
</script>

</body>
</html>