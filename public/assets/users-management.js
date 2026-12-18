(() => {
  const password = document.querySelector('#staff-password');
  const toggle = document.querySelector('[data-password-toggle]');
  if (password && toggle) {
    toggle.addEventListener('click', () => {
      const show = password.type === 'password';
      password.type = show ? 'text' : 'password';
      toggle.textContent = show ? 'Hide' : 'Show';
      toggle.setAttribute('aria-pressed', String(show));
    });
  }

  const form = document.querySelector('[data-staff-create-form]');
  const submit = form?.querySelector('[data-create-submit]');
  if (form && submit) {
    let submitting = false;
    form.addEventListener('submit', event => {
      if (submitting) {
        event.preventDefault();
        return;
      }
      if (!form.reportValidity()) {
        event.preventDefault();
        return;
      }
      submitting = true;
      submit.disabled = true;
      submit.setAttribute('aria-busy', 'true');
      submit.textContent = form.hasAttribute('data-edit-mode') ? 'Saving changes…' : 'Creating account…';
    });
  }

  const dialog = document.querySelector('[data-user-edit-dialog]');
  const editForm = dialog?.querySelector('[data-staff-edit-form]');
  const editSubmit = dialog?.querySelector('[data-edit-submit]');
  if (dialog && editForm && editSubmit) {
    let returnFocusTo = null;
    let editing = false;
    const openEditDialog = button => {
      returnFocusTo = button;
      editForm.querySelector('[data-edit-user-id]').value = button.dataset.userId || '';
      editForm.querySelector('[data-edit-first-name]').value = button.dataset.firstName || '';
      editForm.querySelector('[data-edit-last-name]').value = button.dataset.lastName || '';
      editForm.querySelector('[data-edit-email]').value = button.dataset.email || '';
      if (!dialog.open) dialog.showModal();
      editForm.querySelector('[data-edit-first-name]').focus();
    };

    document.querySelectorAll('[data-user-edit]').forEach(button => {
      button.addEventListener('click', () => openEditDialog(button));
    });
    dialog.querySelectorAll('[data-user-edit-close]').forEach(button => {
      button.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('click', event => {
      if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
      editing = false;
      editSubmit.disabled = false;
      editSubmit.removeAttribute('aria-busy');
      editSubmit.textContent = 'Save Changes';
      returnFocusTo?.focus();
    });
    editForm.addEventListener('submit', event => {
      if (editing) {
        event.preventDefault();
        return;
      }
      if (!editForm.reportValidity()) {
        event.preventDefault();
        return;
      }
      editing = true;
      editSubmit.disabled = true;
      editSubmit.setAttribute('aria-busy', 'true');
      editSubmit.textContent = 'Saving changes…';
    });
    if (dialog.hasAttribute('data-auto-open')) dialog.showModal();
  }
})();
