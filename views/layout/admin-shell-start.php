<?php
$isAdminLayout = true;
$activeAdminNav = $activeAdminNav ?? 'properties';
require APP_ROOT . '/views/layout/header.php';
$propertySectionActive = $activeAdminNav === 'properties';
?>
<div class="admin-layout">
  <header class="admin-topbar">
    <button class="admin-menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="admin-sidebar" data-admin-menu-toggle>
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
    </button>
    <a class="admin-topbar-brand" href="/admin/properties"><span class="admin-brand-mark" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21v-7h6v7M7 10h.01M17 10h.01"/></svg></span><span>Property Library <small>CONTENT MANAGEMENT</small></span></a>
    <div class="admin-topbar-spacer"></div>
    <?php $themeSwitcherId = 'admin-theme'; require APP_ROOT . '/views/layout/theme-switcher.php'; ?>
    <a class="admin-view-site" href="/" target="_blank" rel="noopener">View website <span aria-hidden="true">↗</span></a>
    <span class="admin-topbar-user" title="Signed in as <?= e($staff['email'] ?? '') ?>"><?= e(strtoupper(substr((string)($staff['email'] ?? 'U'), 0, 1))) ?></span>
  </header>
  <div class="admin-workspace">
    <button class="admin-sidebar-backdrop" type="button" aria-label="Close navigation menu" data-admin-sidebar-backdrop hidden></button>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
      <div class="admin-sidebar-heading"><span>WORKSPACE</span><span class="admin-role-badge"><?= e(ucfirst((string)($staff['role'] ?? 'staff'))) ?></span></div>
      <nav class="admin-menu">
        <div class="admin-menu-label">MANAGE</div>
        <a class="admin-menu-link <?= $propertySectionActive ? 'is-active' : '' ?>" href="/admin/properties" <?= $propertySectionActive ? 'aria-current="page"' : '' ?>>
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/></svg><span>Properties</span><span class="admin-menu-chevron" aria-hidden="true">›</span>
        </a>
        <?php if ($propertySectionActive): ?><div class="admin-submenu"><a href="/admin/properties" class="<?= in_array($title ?? '', ['Manage properties'], true) ? 'is-current' : '' ?>">All properties</a><a href="/admin/properties/new" class="<?= ($title ?? '') === 'Add a property' ? 'is-current' : '' ?>">Add property</a></div><?php endif ?>
        <a class="admin-menu-link <?= $activeAdminNav === 'media' ? 'is-active' : '' ?>" href="/admin/media" <?= $activeAdminNav === 'media' ? 'aria-current="page"' : '' ?>>
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-5-5L5 20"/></svg><span>Media</span><span class="admin-menu-chevron" aria-hidden="true">›</span>
        </a>
        <?php if ($activeAdminNav === 'media'): ?><div class="admin-submenu"><a href="/admin/media" class="<?= ($title ?? '') === 'Media Library' ? 'is-current' : '' ?>">Library</a><a href="/admin/media/upload" class="<?= ($title ?? '') === 'Add Media File' ? 'is-current' : '' ?>">Add Media File</a></div><?php endif ?>
        <a class="admin-menu-link <?= $activeAdminNav === 'menus' ? 'is-active' : '' ?>" href="/admin/menus" <?= $activeAdminNav === 'menus' ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16M8 6v.01M8 12v.01M8 18v.01"/></svg><span>Menu Management</span></a>
        <a class="admin-menu-link <?= $activeAdminNav === 'enquiries' ? 'is-active' : '' ?>" href="/admin/enquiries" <?= $activeAdminNav === 'enquiries' ? 'aria-current="page"' : '' ?>>
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v12H8l-4 3zM8 9h8M8 13h5"/></svg><span>Enquiries</span>
        </a>
        <?php if (($staff['role'] ?? '') === 'admin'): ?><a class="admin-menu-link <?= $activeAdminNav === 'users' ? 'is-active' : '' ?>" href="/admin/users" <?= $activeAdminNav === 'users' ? 'aria-current="page"' : '' ?>><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20v-1.5A5.5 5.5 0 0 1 8 13h2a5.5 5.5 0 0 1 5.5 5.5V20M16 5.5a3.5 3.5 0 0 1 0 6.8M18 14a4 4 0 0 1 3.5 4v2"/></svg><span>Users</span></a><?php endif ?>
        <?php if (($staff['role'] ?? '') === 'admin' && $activeAdminNav === 'users'): ?><div class="admin-submenu"><a class="is-current" href="/admin/users" aria-current="page">User management records</a></div><?php endif ?>
        <?php if (($staff['role'] ?? '') === 'admin'): ?><a class="admin-menu-link <?= $activeAdminNav === 'activity-logs' ? 'is-active' : '' ?>" href="/admin/activity-logs" <?= $activeAdminNav === 'activity-logs' ? 'aria-current="page"' : '' ?>><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5M4 19h16M7 15l4-4 3 2 5-6"/><circle cx="19" cy="7" r="1"/></svg><span>Activity logs</span></a><?php endif ?>
      </nav>
      <div class="admin-sidebar-bottom">
        <div class="admin-account"><span class="admin-account-avatar"><?= e(strtoupper(substr((string)($staff['email'] ?? 'U'), 0, 1))) ?></span><span class="admin-account-copy"><strong><?= e($staff['email'] ?? 'Staff account') ?></strong><small><?= e(ucfirst((string)($staff['role'] ?? 'staff'))) ?> account</small></span></div>
        <form method="post" action="/admin/logout"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="admin-signout" type="submit"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>Sign out</button></form>
      </div>
    </aside>
    <div class="admin-content">
<script src="/assets/admin-layout.js?v=<?= is_file(APP_ROOT . '/public/assets/admin-layout.js') ? (int)filemtime(APP_ROOT . '/public/assets/admin-layout.js') : 1 ?>" defer></script>
