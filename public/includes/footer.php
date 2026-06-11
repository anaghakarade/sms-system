      </div> <!-- /#main-content -->
    </main>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- SPA Navigation Script -->
<script>
document.addEventListener("DOMContentLoaded", () => {
  const mainContent = document.getElementById('main-content');
  
  // Intercept clicks on links for SPA feel
  document.body.addEventListener("click", e => {
    let link = e.target.closest('a');
    if (link && link.href && link.hostname === window.location.hostname) {
      // Exclude special links like logout, external, or those marked with data-no-spa
      if (link.hasAttribute('target') || link.href.includes('logout.php') || link.hasAttribute('data-no-spa')) {
        return;
      }
      
      e.preventDefault();
      const url = link.href;

      // Avoid refetching current page if url matches
      if (url === window.location.href) return;

      // Visual feedback: fade out
      mainContent.style.opacity = '0.4';

      fetch(url)
        .then(res => {
          // If server redirects to login (e.g., session expired)
          if (res.redirected && res.url.includes('login.php')) {
            window.location.href = res.url;
            throw new Error('Redirected');
          }
          return res.text();
        })
        .then(html => {
          const parser = new DOMParser();
          const doc = parser.parseFromString(html, 'text/html');
          
          // Update Document Title
          document.title = doc.title;
          
          // Find the new main content
          const newContent = doc.getElementById('main-content');
          if (newContent) {
            mainContent.innerHTML = newContent.innerHTML;
            window.history.pushState({}, doc.title, url);
            
            // Re-evaluate JS scripts inside the new content
            const scripts = mainContent.querySelectorAll("script");
            scripts.forEach(oldScript => {
              const newScript = document.createElement("script");
              Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
              if (oldScript.innerHTML) {
                newScript.appendChild(document.createTextNode(oldScript.innerHTML));
              }
              oldScript.parentNode.replaceChild(newScript, oldScript);
            });
            
            // Update sidebar active states
            document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
            const newActiveLink = document.querySelector(`.sidebar a[href="${url.split('/').pop().split('?')[0]}"]`);
            if (newActiveLink) newActiveLink.classList.add('active');
            
            // Update Topbar Title if there's a title available
            const newTopbarTitle = doc.querySelector('.topbar-title');
            if (newTopbarTitle) {
              const currentTopbarTitle = document.querySelector('.topbar-title');
              if (currentTopbarTitle) currentTopbarTitle.innerHTML = newTopbarTitle.innerHTML;
            }

            // Update Topbar Subtitle if available
            const newTopbarSubtitle = doc.querySelector('.topbar small.text-muted');
            const currentTopbarSubtitle = document.querySelector('.topbar small.text-muted');
            if (newTopbarSubtitle && currentTopbarSubtitle) {
              currentTopbarSubtitle.innerHTML = newTopbarSubtitle.innerHTML;
            } else if (newTopbarSubtitle && !currentTopbarSubtitle) {
                const titleParent = document.querySelector('.topbar-title').parentElement;
                const cloned = newTopbarSubtitle.cloneNode(true);
                titleParent.appendChild(cloned);
            } else if (!newTopbarSubtitle && currentTopbarSubtitle) {
                currentTopbarSubtitle.remove();
            }

          } else {
            // Unhandled structure, fallback to full reload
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

  // Handle back/forward navigation
  window.addEventListener("popstate", () => {
    window.location.reload();
  });
});
</script>

</body>
</html>
