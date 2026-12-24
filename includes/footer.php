    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
  const body = document.body;
  const collapseBtn = document.getElementById('sidebarCollapseBtn');
  const mobileBtn = document.getElementById('mobileMenuBtn');
  const backdrop = document.getElementById('sidebarBackdrop');

  if (collapseBtn) {
    collapseBtn.setAttribute('aria-expanded', body.classList.contains('sidebar-collapsed') ? 'false' : 'true');
    collapseBtn.addEventListener('click', function() {
      const collapsed = body.classList.toggle('sidebar-collapsed');
      localStorage.setItem('qr_sidebar_collapsed', collapsed ? '1' : '0');
      collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    });
  }

  function closeMobileMenu() {
    if (!body.classList.contains('sidebar-mobile-open')) return;
    body.classList.remove('sidebar-mobile-open');
    if (mobileBtn) {
      mobileBtn.setAttribute('aria-expanded', 'false');
      mobileBtn.focus();
    }
  }

  if (mobileBtn) {
    mobileBtn.addEventListener('click', function() {
      const open = body.classList.toggle('sidebar-mobile-open');
      mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', closeMobileMenu);
  }

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeMobileMenu();
    }
  });
})();
</script>
</body>
</html>
