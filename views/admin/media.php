<?php $title = 'Media Library'; $activeAdminNav = 'media'; require APP_ROOT . '/views/layout/admin-shell-start.php'; ?>
<div class="container py-4 py-lg-5">
  <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div><h1 class="h2 mb-1">Media Library</h1><p class="text-muted-strong mb-0"><?= (int)$totalCount ?> uploaded picture<?= $totalCount === 1 ? '' : 's' ?> across property listings</p></div>
    <a class="btn btn-success" href="/admin/media/upload">Add Media File</a>
  </div>
  <?php if ($message = flash('success')): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif ?>
  <?php if ($items): ?><div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 row-cols-xxl-4 g-3">
    <?php foreach ($items as $item): ?><?php $statusClasses = ['published'=>'success','pending_review'=>'warning','rejected'=>'danger','archived'=>'dark','draft'=>'secondary']; ?>
      <div class="col"><article class="card h-100 border-0 shadow-sm overflow-hidden">
        <a class="media-library-image" href="/media/<?= (int)$item['id'] ?>" target="_blank" rel="noopener" aria-label="Open image: <?= e($item['original_name']) ?>"><img src="/media/<?= (int)$item['id'] ?>" alt="<?= e($item['alt_text'] ?: $item['original_name']) ?>" loading="lazy"></a>
        <div class="card-body"><div class="d-flex justify-content-between align-items-start gap-2"><div class="fw-semibold text-break"><?= e($item['original_name']) ?></div><span class="badge text-bg-light"><?= e(ucwords(str_replace('_', ' ', $item['media_type']))) ?></span></div>
          <div class="small text-muted-strong mt-2"><a href="/admin/properties/<?= (int)$item['property_id'] ?>/edit"><?= e($item['property_title']) ?></a></div>
          <div class="d-flex justify-content-between align-items-center gap-2 mt-3"><span class="badge text-bg-<?= e($statusClasses[$item['publication_status']] ?? 'secondary') ?>"><?= e(ucwords(str_replace('_', ' ', $item['publication_status']))) ?></span><span class="small text-muted-strong"><?= e(number_format((int)$item['file_size'] / 1024)) ?> KB</span></div>
        </div>
      </article></div>
    <?php endforeach ?>
  </div><?php else: ?><div class="bg-white rounded-4 shadow-sm p-4 p-lg-5 text-center"><div class="h5">No pictures in the library yet</div><p class="text-muted-strong">Upload property pictures and they will appear here for staff.</p><a class="btn btn-success" href="/admin/media/upload">Add Media File</a></div><?php endif ?>
  <?php if ($totalPages > 1): ?><nav class="d-flex justify-content-between align-items-center gap-3 mt-4" aria-label="Media library pages"><span class="small text-muted-strong">Page <?= (int)$page ?> of <?= (int)$totalPages ?></span><div class="d-flex gap-2"><?php if ($page > 1): ?><a class="btn btn-sm btn-outline-success" href="/admin/media?page=<?= (int)$page - 1 ?>">Previous</a><?php endif ?><?php if ($page < $totalPages): ?><a class="btn btn-sm btn-outline-success" href="/admin/media?page=<?= (int)$page + 1 ?>">Next</a><?php endif ?></div></nav><?php endif ?>
</div>
<?php require APP_ROOT . '/views/layout/admin-shell-end.php'; require APP_ROOT . '/views/layout/footer.php'; ?>
