(() => {
  const toggle = document.querySelector('[data-admin-menu-toggle]');
  const backdrop = document.querySelector('[data-admin-sidebar-backdrop]');
  const sidebar = document.getElementById('admin-sidebar');
  if (!toggle || !backdrop || !sidebar) return;

  const setOpen = (open) => {
    document.body.classList.toggle('admin-menu-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
    backdrop.hidden = !open;
    if (open) sidebar.querySelector('a')?.focus({ preventScroll: true });
    else toggle.focus({ preventScroll: true });
  };

  toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
  backdrop.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && document.body.classList.contains('admin-menu-open')) setOpen(false);
    if (event.key === 'Tab' && document.body.classList.contains('admin-menu-open') && window.matchMedia('(max-width: 991.98px)').matches) {
      const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled])')];
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last?.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first?.focus();
      }
    }
  });
  sidebar.addEventListener('click', (event) => {
    if (event.target.closest('a') && window.matchMedia('(max-width: 991.98px)').matches) setOpen(false);
  });
  window.matchMedia('(min-width: 992px)').addEventListener('change', (event) => {
    if (event.matches) {
      document.body.classList.remove('admin-menu-open');
      toggle.setAttribute('aria-expanded', 'false');
      backdrop.hidden = true;
    }
  });
})();
