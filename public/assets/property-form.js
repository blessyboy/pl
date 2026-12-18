document.addEventListener('click', (event) => {
  if (!(event.target instanceof Element)) return;

  const addButton = event.target.closest('[data-add-detail]');
  if (addButton) {
    const list = document.querySelector('[data-detail-list]');
    const template = document.querySelector('[data-detail-template]');
    if (list && template instanceof HTMLTemplateElement) {
      list.append(template.content.cloneNode(true));
      list.querySelector('[data-detail-row]:last-child input')?.focus();
    }
    return;
  }

  const removeButton = event.target.closest('[data-remove-detail]');
  if (removeButton) removeButton.closest('[data-detail-row]')?.remove();

  const moveUpButton = event.target.closest('[data-move-gallery-up]');
  const moveDownButton = event.target.closest('[data-move-gallery-down]');
  if (!moveUpButton && !moveDownButton) return;

  const item = event.target.closest('[data-gallery-item]');
  const list = item?.parentElement;
  if (!item || !list?.matches('[data-gallery-list]')) return;

  if (moveUpButton && item.previousElementSibling) {
    list.insertBefore(item, item.previousElementSibling);
  } else if (moveDownButton && item.nextElementSibling) {
    list.insertBefore(item.nextElementSibling, item);
  }

  const galleryItems = [...list.querySelectorAll('[data-gallery-item]')];
  galleryItems.forEach((galleryItem, index) => {
    const orderInput = galleryItem.querySelector('[data-gallery-order]');
    const orderLabel = galleryItem.querySelector('[data-order-label]');
    const up = galleryItem.querySelector('[data-move-gallery-up]');
    const down = galleryItem.querySelector('[data-move-gallery-down]');
    if (orderInput) orderInput.value = String(index);
    if (orderLabel) orderLabel.textContent = String(index + 1);
    if (up) up.disabled = index === 0;
    if (down) down.disabled = index === galleryItems.length - 1;
  });

  const status = document.querySelector('[data-gallery-status]');
  const movedItem = event.target.closest('[data-gallery-item]');
  const movedPosition = galleryItems.indexOf(movedItem) + 1;
  if (status && movedItem) {
    const name = movedItem.querySelector('img')?.alt || 'Gallery image';
    status.textContent = `${name} moved to position ${movedPosition} of ${galleryItems.length}. Save the property to keep this order.`;
  }
});

const statusSelect = document.querySelector('#status[name="publication_status"]');
const rejectionReason = document.querySelector('[data-rejection-reason]');
const rejectionInput = rejectionReason?.querySelector('textarea');
if (statusSelect && rejectionReason) {
  const syncRejectionReason = () => {
    const rejected = statusSelect.value === 'rejected';
    rejectionReason.hidden = !rejected;
    if (rejectionInput) rejectionInput.required = rejected;
  };
  statusSelect.addEventListener('change', syncRejectionReason);
  syncRejectionReason();
}

document.querySelectorAll('[data-gallery-list]').forEach((list) => {
  const items = [...list.querySelectorAll('[data-gallery-item]')];
  items.forEach((item, index) => {
    const up = item.querySelector('[data-move-gallery-up]');
    const down = item.querySelector('[data-move-gallery-down]');
    if (up) up.disabled = index === 0;
    if (down) down.disabled = index === items.length - 1;
  });
});
