<?php $title = 'Add Media File'; $activeAdminNav = 'media'; require APP_ROOT . '/views/layout/admin-shell-start.php'; ?>
<div class="container py-4 py-lg-5 media-upload-page">
  <header class="media-upload-heading">
    <a class="small text-success text-decoration-none" href="/admin/media">← Media Library</a>
    <h1 class="h2 mt-2 mb-1">Add Media File</h1>
    <p class="text-muted-strong mb-0">Upload images to the media library. Images are converted to WebP when saved.</p>
  </header>
  <?php if ($errors): ?><div class="alert alert-danger" role="alert"><strong>Upload could not be completed:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
  <form class="media-upload-form" method="post" action="/admin/media/upload" enctype="multipart/form-data" data-upload-form>
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="mb-4">
      <label class="form-label fw-semibold" for="media-images">Pictures <span class="text-danger">*</span></label>
      <label class="media-dropzone" for="media-images" data-dropzone>
        <span class="media-drop-icon" aria-hidden="true">⇧</span>
        <strong>Drop images here or browse</strong>
        <span data-file-label>JPEG, PNG, or WebP · up to 8 MB each · choose up to 20 pictures per upload.</span>
        <input class="form-control" type="file" id="media-images" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple required data-upload-input>
      </label>
      <div class="progress mt-3" data-upload-progress hidden><div class="progress-bar" role="progressbar" style="width:0%" aria-valuemin="0" aria-valuemax="100">0%</div></div>
    </div>
    <div class="mb-4">
      <label class="form-label" for="media-alt-text">Alt text</label>
      <input class="form-control" id="media-alt-text" name="alt_text" maxlength="255" value="<?= e($altText ?? '') ?>">
      <div class="form-text">This description is applied to each uploaded picture. You can edit individual descriptions in the property editor.</div>
    </div>
    <div class="media-upload-actions"><button class="btn btn-success" type="submit">Upload pictures</button><a class="btn btn-outline-secondary" href="/admin/media">Cancel</a></div>
  </form>
</div>
<script src="/assets/media-library.js?v=<?= is_file(APP_ROOT . '/public/assets/media-library.js') ? (int)filemtime(APP_ROOT . '/public/assets/media-library.js') : 1 ?>" defer></script>
<?php require APP_ROOT . '/views/layout/admin-shell-end.php'; require APP_ROOT . '/views/layout/footer.php'; ?>
