<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Browse property listings across Ghana with Property Library.">
  <title><?= e($title ?? 'Property Library') ?> | Property Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  <script src="/assets/theme.js?v=<?= is_file(APP_ROOT . '/public/assets/theme.js') ? (int)filemtime(APP_ROOT . '/public/assets/theme.js') : 1 ?>"></script>
  <link href="/assets/app.css?v=<?= is_file(APP_ROOT . '/public/assets/app.css') ? (int)filemtime(APP_ROOT . '/public/assets/app.css') : 1 ?>" rel="stylesheet">
</head>
<body class="<?= !empty($isAdminLayout) ? 'admin-body' : '' ?>">
<?php if (empty($isAdminLayout)): ?><nav class="navbar navbar-expand-lg bg-white border-bottom"><div class="container py-2">
  <a class="navbar-brand text-success" href="/">Property Library</a>
  <div class="ms-auto d-flex flex-wrap gap-3 align-items-center"><a class="link-dark text-decoration-none" href="/?transaction_type=sale">Buy</a><a class="link-dark text-decoration-none" href="/?transaction_type=rent">Rent</a><?php $themeSwitcherId = 'public-theme'; require APP_ROOT . '/views/layout/theme-switcher.php'; ?><a class="btn btn-outline-success btn-sm" href="/admin/login">Staff login</a></div>
</div></nav><?php endif ?>
<main class="<?= !empty($isAdminLayout) ? 'admin-page' : '' ?>">
