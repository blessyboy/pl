(() => {
  const storageKey = 'pl-theme-preference';
  const choices = ['light', 'dark', 'system'];
  const root = document.documentElement;
  const systemPreference = window.matchMedia('(prefers-color-scheme: dark)');
  let preference = 'system';

  try {
    const saved = window.localStorage.getItem(storageKey);
    if (choices.includes(saved)) preference = saved;
  } catch {
    // Keep the system preference if browser storage is disabled.
  }

  const resolvedTheme = () => preference === 'system'
    ? (systemPreference.matches ? 'dark' : 'light')
    : preference;

  const syncControls = () => {
    document.querySelectorAll('[data-theme-choice]').forEach((control) => {
      control.checked = control.value === preference;
    });
  };

  const applyTheme = () => {
    const resolved = resolvedTheme();
    root.dataset.plTheme = preference;
    root.dataset.bsTheme = resolved;
    root.style.colorScheme = resolved;
    syncControls();
    window.dispatchEvent(new CustomEvent('pl-theme-change', { detail: { preference, resolved } }));
  };

  const setTheme = (nextPreference) => {
    if (!choices.includes(nextPreference)) return;
    preference = nextPreference;
    try {
      window.localStorage.setItem(storageKey, preference);
    } catch {
      // Theme still changes for this page when storage is unavailable.
    }
    applyTheme();
  };

  window.PropertyLibraryTheme = Object.freeze({ getPreference: () => preference, setTheme });
  applyTheme();
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', syncControls, { once: true });
  } else {
    syncControls();
  }

  document.addEventListener('change', (event) => {
    const control = event.target;
    if (control instanceof HTMLInputElement && control.matches('[data-theme-choice]') && control.checked) {
      setTheme(control.value);
    }
  });

  const applySystemPreference = () => {
    if (preference === 'system') applyTheme();
  };
  if (typeof systemPreference.addEventListener === 'function') {
    systemPreference.addEventListener('change', applySystemPreference);
  } else {
    systemPreference.addListener(applySystemPreference);
  }

  window.addEventListener('storage', (event) => {
    if (event.key !== storageKey && event.key !== null) return;
    const saved = event.key === null ? null : event.newValue;
    preference = choices.includes(saved) ? saved : 'system';
    applyTheme();
  });
})();
