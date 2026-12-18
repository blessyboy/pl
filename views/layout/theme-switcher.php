<?php $themeSwitcherId = $themeSwitcherId ?? 'pl-theme'; ?>
<fieldset class="theme-switcher" data-theme-switcher>
  <legend class="visually-hidden">Color theme preference</legend>
  <div class="theme-switcher-options">
    <input class="theme-switcher-input" id="<?= e($themeSwitcherId) ?>-light" type="radio" name="<?= e($themeSwitcherId) ?>-preference" value="light" data-theme-choice>
    <label class="theme-switcher-option" for="<?= e($themeSwitcherId) ?>-light" title="Light theme"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg><span>Light</span></label>
    <input class="theme-switcher-input" id="<?= e($themeSwitcherId) ?>-dark" type="radio" name="<?= e($themeSwitcherId) ?>-preference" value="dark" data-theme-choice>
    <label class="theme-switcher-option" for="<?= e($themeSwitcherId) ?>-dark" title="Dark theme"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5a8.6 8.6 0 1 0 12 12Z"/></svg><span>Dark</span></label>
    <input class="theme-switcher-input" id="<?= e($themeSwitcherId) ?>-system" type="radio" name="<?= e($themeSwitcherId) ?>-preference" value="system" data-theme-choice>
    <label class="theme-switcher-option" for="<?= e($themeSwitcherId) ?>-system" title="Use system theme"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/></svg><span>System</span></label>
  </div>
</fieldset>
