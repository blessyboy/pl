const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const themeScript = fs.readFileSync(path.join(__dirname, '..', 'public', 'assets', 'theme.js'), 'utf8');
const themeCss = fs.readFileSync(path.join(__dirname, '..', 'public', 'assets', 'app.css'), 'utf8');

class MockInputElement {
  constructor(value) {
    this.value = value;
    this.checked = false;
  }

  matches(selector) {
    return selector === '[data-theme-choice]';
  }
}

function createThemeEnvironment({ savedTheme = null, systemIsDark = false } = {}) {
  const controls = ['light', 'dark', 'system'].map((value) => new MockInputElement(value));
  const listeners = { document: {}, window: {}, system: {} };
  const storage = new Map(savedTheme === null ? [] : [['pl-theme-preference', savedTheme]]);
  const root = { dataset: {}, style: {} };
  const system = {
    matches: systemIsDark,
    addEventListener: (event, callback) => { listeners.system[event] = callback; },
  };
  const document = {
    readyState: 'complete',
    documentElement: root,
    querySelectorAll: (selector) => selector === '[data-theme-choice]' ? controls : [],
    addEventListener: (event, callback) => { listeners.document[event] = callback; },
  };
  const window = {
    matchMedia: () => system,
    localStorage: {
      getItem: (key) => storage.get(key) ?? null,
      setItem: (key, value) => storage.set(key, value),
    },
    addEventListener: (event, callback) => { listeners.window[event] = callback; },
    dispatchEvent: () => true,
  };
  const context = {
    window,
    document,
    HTMLInputElement: MockInputElement,
    CustomEvent: class CustomEvent { constructor(type, options) { this.type = type; this.detail = options.detail; } },
  };
  vm.runInNewContext(themeScript, context, { filename: 'theme.js' });
  return { root, controls, listeners, storage, system, window };
}

function themeTokens(dark) {
  const block = themeCss.match(dark ? /:root\[data-bs-theme="dark"\]\s*\{([^}]+)\}/ : /:root\s*\{([^}]+)\}/);
  assert.ok(block, `Missing ${dark ? 'dark' : 'light'} theme tokens`);
  return Object.fromEntries([...block[1].matchAll(/(--pl-[\w-]+):\s*(#[\da-f]{6})/gi)].map((match) => [match[1], match[2]]));
}

function luminance(hex) {
  const channels = hex.match(/[\da-f]{2}/gi).map((channel) => parseInt(channel, 16) / 255);
  const linear = channels.map((channel) => channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4);
  return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
}

function contrast(first, second) {
  const values = [luminance(first), luminance(second)].sort((a, b) => b - a);
  return (values[0] + 0.05) / (values[1] + 0.05);
}

test('system default follows the operating system and keeps System selected', () => {
  const env = createThemeEnvironment();
  assert.equal(env.root.dataset.plTheme, 'system');
  assert.equal(env.root.dataset.bsTheme, 'light');
  assert.equal(env.controls.find((control) => control.checked).value, 'system');

  env.system.matches = true;
  env.listeners.system.change();
  assert.equal(env.root.dataset.bsTheme, 'dark');
  assert.equal(env.controls.find((control) => control.checked).value, 'system');
});

test('saved explicit themes are restored and theme changes persist', () => {
  const env = createThemeEnvironment({ savedTheme: 'dark' });
  assert.equal(env.root.dataset.bsTheme, 'dark');
  assert.equal(env.controls.find((control) => control.checked).value, 'dark');

  env.window.PropertyLibraryTheme.setTheme('light');
  assert.equal(env.root.dataset.bsTheme, 'light');
  assert.equal(env.storage.get('pl-theme-preference'), 'light');
  assert.equal(env.controls.find((control) => control.checked).value, 'light');
});

test('cross-tab preference changes apply and invalid choices are ignored', () => {
  const env = createThemeEnvironment({ savedTheme: 'light' });
  env.storage.set('pl-theme-preference', 'dark');
  env.listeners.window.storage({ key: 'pl-theme-preference', newValue: 'dark' });
  assert.equal(env.root.dataset.bsTheme, 'dark');

  env.window.PropertyLibraryTheme.setTheme('sepia');
  assert.equal(env.root.dataset.plTheme, 'dark');
  assert.equal(env.storage.get('pl-theme-preference'), 'dark');
});

test('primary text, muted text, and links meet WCAG AA contrast on theme backgrounds', () => {
  for (const dark of [false, true]) {
    const tokens = themeTokens(dark);
    for (const foreground of ['--pl-ink', '--pl-muted', '--pl-link']) {
      assert.ok(contrast(tokens[foreground], tokens['--pl-surface']) >= 4.5, `${foreground} lacks contrast in ${dark ? 'dark' : 'light'} mode`);
    }
  }
});

test('all public and authenticated admin views inherit the shared theme controls', () => {
  const viewsRoot = path.join(__dirname, '..', 'views');
  const publicViews = ['catalog.php', 'property.php', 'not-found.php'];
  for (const view of publicViews) {
    assert.match(fs.readFileSync(path.join(viewsRoot, view), 'utf8'), /views\/layout\/header\.php/);
  }

  const adminDirectory = path.join(viewsRoot, 'admin');
  for (const viewName of fs.readdirSync(adminDirectory).filter((name) => name.endsWith('.php'))) {
    const source = fs.readFileSync(path.join(adminDirectory, viewName), 'utf8');
    if (viewName === 'login.php') {
      assert.match(source, /views\/layout\/header\.php/);
    } else {
      assert.match(source, /views\/layout\/admin-shell-start\.php/, `${viewName} should use the shared admin shell`);
    }
  }

  assert.match(fs.readFileSync(path.join(viewsRoot, 'layout', 'header.php'), 'utf8'), /theme\.js/);
  assert.match(fs.readFileSync(path.join(viewsRoot, 'layout', 'admin-shell-start.php'), 'utf8'), /theme-switcher\.php/);
});
