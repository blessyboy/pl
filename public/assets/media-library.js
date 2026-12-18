(() => {
  const grid = document.querySelector('[data-media-grid]');
  const toolbar = document.querySelector('[data-media-toolbar]');
  const modal = document.querySelector('[data-media-modal]');
  const uploadForm = document.querySelector('[data-upload-form]');
  if (uploadForm) {
    const input = uploadForm.querySelector('[data-upload-input]'), zone = uploadForm.querySelector('[data-dropzone]'), label = uploadForm.querySelector('[data-file-label]');
    const update = files => { label.textContent = files.length ? `${files.length} file${files.length === 1 ? '' : 's'} selected: ${[...files].map(file => file.name).join(', ')}` : 'JPEG, PNG, or WebP · up to 8 MB each · choose up to 20 pictures per upload.'; };
    input.addEventListener('change', () => update(input.files));
    ['dragenter','dragover'].forEach(type => zone.addEventListener(type, event => { event.preventDefault(); zone.classList.add('is-dragging'); }));
    ['dragleave','drop'].forEach(type => zone.addEventListener(type, event => { event.preventDefault(); zone.classList.remove('is-dragging'); }));
    zone.addEventListener('drop', event => { if (event.dataTransfer.files.length) { input.files = event.dataTransfer.files; update(input.files); } });
    uploadForm.addEventListener('submit', event => { const files = [...input.files]; const invalid = files.find(file => !['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 8 * 1024 * 1024); if (!files.length || files.length > 20 || invalid) { event.preventDefault(); alert(invalid ? `${invalid.name} is not a valid JPEG, PNG, or WebP file under 8 MB.` : 'Choose between 1 and 20 images.'); return; } const box = uploadForm.querySelector('[data-upload-progress]'), bar = box.querySelector('.progress-bar'); box.hidden = false; let progress = 4; const timer = setInterval(() => { progress = Math.min(92, progress + Math.random() * 9); bar.style.width = `${progress}%`; bar.textContent = `${Math.round(progress)}%`; }, 250); window.addEventListener('pagehide', () => clearInterval(timer), { once: true }); });
  }
  if (!toolbar) return;
  const viewButtons = [...document.querySelectorAll('[data-view]')];
  const setView = view => {
    if (grid) grid.classList.toggle('is-list', view === 'list');
    viewButtons.forEach(button => { const active = button.dataset.view === view; button.classList.toggle('is-current', active); button.setAttribute('aria-pressed', String(active)); });
    try { localStorage.setItem('pl-media-view', view); } catch {}
  };
  try { setView(localStorage.getItem('pl-media-view') === 'list' ? 'list' : 'grid'); } catch { setView('grid'); }
  viewButtons.forEach(button => button.addEventListener('click', () => setView(button.dataset.view)));
  const search = toolbar.querySelector('[type=search]');
  const clearSearch = toolbar.querySelector('[data-clear-search]');
  search.addEventListener('input', () => { clearSearch.hidden = !search.value; clearTimeout(search._timer); search._timer = setTimeout(() => toolbar.requestSubmit(), 350); });
  clearSearch.addEventListener('click', () => { search.value = ''; toolbar.requestSubmit(); });
  toolbar.querySelectorAll('select').forEach(select => select.addEventListener('change', () => toolbar.requestSubmit()));

  let selecting = false; const selected = new Set();
  const bulkToggle = document.querySelector('[data-bulk-toggle]'), cancel = document.querySelector('[data-bulk-cancel]'), del = document.querySelector('[data-bulk-delete]'), count = document.querySelector('[data-selected-count]');
  const syncSelection = () => { document.querySelectorAll('[data-media-item]').forEach(tile => { const on = selected.has(tile.dataset.id); tile.classList.toggle('is-selected', on); tile.setAttribute('aria-pressed', String(on)); }); count.textContent = `${selected.size} selected`; count.hidden = !selecting; cancel.hidden = !selecting; del.hidden = !selecting || selected.size === 0; bulkToggle.hidden = selecting; };
  bulkToggle.addEventListener('click', () => { selecting = true; syncSelection(); });
  cancel.addEventListener('click', () => { selecting = false; selected.clear(); syncSelection(); });
  document.querySelectorAll('[data-media-item]').forEach(tile => tile.addEventListener('click', () => { if (selecting) { selected.has(tile.dataset.id) ? selected.delete(tile.dataset.id) : selected.add(tile.dataset.id); syncSelection(); } else openDetails(tile); }));
  del.addEventListener('click', () => { if (!selected.size || !confirm(`Delete ${selected.size} selected file${selected.size === 1 ? '' : 's'} permanently?`)) return; const holder = document.querySelector('[data-bulk-inputs]'); holder.replaceChildren(...[...selected].map(id => { const input = document.createElement('input'); input.type = 'hidden'; input.name = 'media_ids[]'; input.value = id; return input; })); document.querySelector('[data-bulk-form]').requestSubmit(); });

  const by = selector => modal.querySelector(selector);
  const tiles = () => [...document.querySelectorAll('[data-media-item]')];
  let activeIndex = 0;
  async function openDetails(tile) {
    if (!modal) return;
    activeIndex = tiles().indexOf(tile);
    try {
      const response = await fetch(`/admin/media/${tile.dataset.id}`, { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('Could not load media details.');
      const { item, url } = await response.json();
      by('[data-modal-name]').textContent = item.original_name; by('[data-modal-type]').textContent = item.mime_type; by('[data-modal-size]').textContent = `${(Number(item.file_size) / 1024).toFixed(0)} KB`; by('[data-modal-date]').textContent = new Date(item.created_at.replace(' ', 'T')).toLocaleString(); by('[data-modal-by]').textContent = item.uploaded_by; by('[data-modal-property]').textContent = item.property_title;
      const link = by('[data-modal-url]'); link.href = url; link.textContent = `${location.origin}${url}`; by('[data-modal-download]').href = url;
      by('[data-modal-edit]').action = `/admin/media/${item.id}/details`; by('[data-modal-delete]').action = `/admin/media/${item.id}/delete`; by('[data-modal-edit] [name=alt_text]').value = item.alt_text || '';
      const preview = by('[data-modal-preview]'); preview.replaceChildren();
      if (item.mime_type.startsWith('image/')) { const img = document.createElement('img'); img.src = url; img.alt = item.alt_text || item.original_name; preview.append(img); }
      else { const icon = document.createElement('span'); icon.className = 'media-file-icon media-file-icon-large'; icon.textContent = item.mime_type === 'application/pdf' ? 'PDF' : 'DOC'; preview.append(icon); }
      modal.showModal();
    } catch (error) { alert(error.message); }
  }
  by('[data-modal-close]').addEventListener('click', () => modal.close());
  by('[data-modal-prev]').addEventListener('click', () => { const list = tiles(); if (list.length) openDetails(list[(activeIndex - 1 + list.length) % list.length]); });
  by('[data-modal-next]').addEventListener('click', () => { const list = tiles(); if (list.length) openDetails(list[(activeIndex + 1) % list.length]); });
  by('[data-copy-url]').addEventListener('click', async () => { try { await navigator.clipboard.writeText(by('[data-modal-url]').href); by('[data-copy-url]').textContent = 'Copied'; } catch { by('[data-modal-url]').focus(); } });
  by('[data-modal-delete]').addEventListener('submit', event => { if (!confirm('Delete this media file permanently? It will also be removed from its property.')) event.preventDefault(); });
  document.addEventListener('keydown', event => { if (modal?.open && event.key === 'ArrowRight') by('[data-modal-next]').click(); if (modal?.open && event.key === 'ArrowLeft') by('[data-modal-prev]').click(); });
})();
