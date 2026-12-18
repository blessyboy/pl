<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="description" content="Browse property listings across Ghana with Property Library.">
  <title><?= e($title ?? 'Property Library') ?> | Property Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  <script src="/assets/theme.js?v=<?= is_file(APP_ROOT . '/public/assets/theme.js') ? (int)filemtime(APP_ROOT . '/public/assets/theme.js') : 1 ?>"></script>
  <script src="/assets/activity-tracker.js?v=<?= is_file(APP_ROOT . '/public/assets/activity-tracker.js') ? (int)filemtime(APP_ROOT . '/public/assets/activity-tracker.js') : 1 ?>" defer></script>
  <link href="/assets/app.css?v=<?= is_file(APP_ROOT . '/public/assets/app.css') ? (int)filemtime(APP_ROOT . '/public/assets/app.css') : 1 ?>" rel="stylesheet">
</head>
<body class="<?= !empty($isAdminLayout) ? 'admin-body' : '' ?>">
<?php if (empty($isAdminLayout)): ?>
<header class="site-header">
  <div class="site-header-inner">
    <a class="site-logo" href="/" aria-label="Property Library home"><img src="/assets/pl-logo.png" alt="Property Library"></a>
    <button class="site-nav-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="site-navigation" data-site-nav-toggle><span></span><span></span><span></span></button>
    <nav class="site-navigation" id="site-navigation" aria-label="Main navigation" data-site-navigation>
      <button class="site-navigation-close" type="button" data-site-nav-close>Close menu <span aria-hidden="true">×</span></button>
      <ul class="site-menu">
        <?php foreach (($publicMenu ?? []) as $item): $hasChildren = !empty($item['children']); $destination = (string)($item['destination_url'] ?? ''); $isExternal = str_starts_with($destination, 'http'); $currentUrl = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_QUERY) ?: ''; $destinationQuery = parse_url($destination, PHP_URL_QUERY) ?: ''; parse_str($currentUrl, $currentParams); parse_str($destinationQuery, $destinationParams); $queryMatches = true; foreach ($destinationParams as $key => $value) if (($currentParams[$key] ?? null) !== $value) $queryMatches = false; $isActive = !$isExternal && parse_url($destination, PHP_URL_PATH) === (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/') && $queryMatches; ?>
          <li class="site-menu-item <?= $hasChildren ? 'has-children' : '' ?> <?= $isActive ? 'is-active' : '' ?>">
            <div class="site-menu-parent">
              <?php if (!empty($item['destination_url'])): ?><a href="<?= e($item['destination_url']) ?>" <?= $isActive ? 'aria-current="page"' : '' ?> <?= $item['link_target']==='_blank' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?php if (!empty($item['menu_icon'])): ?><span class="site-menu-icon" aria-hidden="true"><?= e($item['menu_icon']) ?></span><?php endif ?><?= e($item['title']) ?></a><?php else: ?><span><?= e($item['title']) ?></span><?php endif ?>
              <?php if ($hasChildren): ?><button type="button" aria-label="Toggle <?= e($item['title']) ?> submenu" aria-expanded="false" data-site-dropdown-toggle><span aria-hidden="true">⌄</span></button><?php endif ?>
            </div>
            <?php if ($hasChildren): ?><ul class="site-submenu" hidden><?php foreach ($item['children'] as $child): ?><li><a href="<?= e($child['destination_url'] ?? '#') ?>" <?= ($child['link_target']??'_self')==='_blank' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($child['title']) ?></a></li><?php endforeach ?></ul><?php endif ?>
          </li>
        <?php endforeach ?>
      </ul>
    </nav>
    <?php $themeSwitcherId = 'public-theme'; require APP_ROOT . '/views/layout/theme-switcher.php'; ?>
  </div>
</header>
<script src="/assets/menu-management.js?v=<?= is_file(APP_ROOT . '/public/assets/menu-management.js') ? (int)filemtime(APP_ROOT . '/public/assets/menu-management.js') : 1 ?>" defer></script>
<?php endif ?>
<main class="<?= !empty($isAdminLayout) ? 'admin-page' : '' ?>">
