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
})();
