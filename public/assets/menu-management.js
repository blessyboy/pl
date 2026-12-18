(() => {
  const rows = document.querySelector('[data-menu-rows]');
  if (!rows) return;
  let dragged = null;
  rows.addEventListener('dragstart', event => { dragged = event.target.closest('[data-menu-row]'); if (dragged) { dragged.classList.add('is-dragging'); event.dataTransfer.effectAllowed = 'move'; } });
  rows.addEventListener('dragend', () => { dragged?.classList.remove('is-dragging'); dragged = null; });
  rows.addEventListener('dragover', event => { event.preventDefault(); const target = event.target.closest('[data-menu-row]'); if (!dragged || !target || target === dragged) return; const box = target.getBoundingClientRect(); rows.insertBefore(dragged, event.clientY < box.top + box.height / 2 ? target : target.nextSibling); });
  document.querySelector('[data-save-menu-order]')?.addEventListener('click', () => { const form = document.querySelector('[data-menu-reorder]'); form.querySelectorAll('[name="item_ids[]"]').forEach(input => input.remove()); rows.querySelectorAll('[data-menu-row]').forEach(row => { const input = document.createElement('input'); input.type = 'hidden'; input.name = 'item_ids[]'; input.value = row.dataset.id; form.append(input); }); form.requestSubmit(); });
})();

(() => {
  const toggle = document.querySelector('[data-site-nav-toggle]');
  const nav = document.querySelector('[data-site-navigation]');
  if (toggle && nav) {
    toggle.addEventListener('click', () => { const open = toggle.getAttribute('aria-expanded') !== 'true'; toggle.setAttribute('aria-expanded', String(open)); toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation'); nav.classList.toggle('is-open', open); });
    const close = () => { nav.classList.remove('is-open'); toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', 'Open navigation'); toggle.focus(); };
    nav.querySelector('[data-site-nav-close]')?.addEventListener('click', close);
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && nav.classList.contains('is-open')) { nav.classList.remove('is-open'); toggle.setAttribute('aria-expanded', 'false'); toggle.focus(); } });
    document.addEventListener('click', event => { if (nav.classList.contains('is-open') && event.target instanceof Node && !nav.contains(event.target) && !toggle.contains(event.target)) { nav.classList.remove('is-open'); toggle.setAttribute('aria-expanded', 'false'); } });
  }
  document.querySelectorAll('[data-site-dropdown-toggle]').forEach(button => button.addEventListener('click', () => { const expanded = button.getAttribute('aria-expanded') === 'true'; button.setAttribute('aria-expanded', String(!expanded)); const submenu = button.closest('.site-menu-item')?.querySelector('.site-submenu'); if (submenu) submenu.hidden = expanded; }));
  document.addEventListener('click', event => { if (!(event.target instanceof Element)) return; document.querySelectorAll('.site-menu-item.has-children').forEach(item => { if (!item.contains(event.target)) { item.querySelector('[data-site-dropdown-toggle]')?.setAttribute('aria-expanded', 'false'); const submenu = item.querySelector('.site-submenu'); if (submenu) submenu.hidden = true; } }); });
})();
