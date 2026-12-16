<?php $title = 'Enquiries'; require APP_ROOT . '/views/layout/header.php'; ?>
<div class="admin-nav text-white">
  <div class="container py-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div class="d-flex gap-3 align-items-center"><strong>Property Library CMS</strong><a class="link-light" href="/admin/properties">Properties</a><a class="link-light" href="/admin/enquiries" aria-current="page">Enquiries</a></div>
    <form method="post" action="/admin/logout"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-sm btn-outline-light">Sign out</button></form>
  </div>
</div>
<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div><h1 class="h2 mb-1">Enquiries</h1><p class="text-muted-strong mb-0">Review messages and track follow-up. Showing up to 100 recent enquiries.</p></div>
    <form method="get" action="/admin/enquiries" class="d-flex gap-2 align-items-end">
      <div><label class="form-label mb-1" for="status-filter">Filter by status</label><select class="form-select" id="status-filter" name="status"><option value="">All statuses</option><?php foreach (['new'=>'New','in_progress'=>'In progress','resolved'=>'Resolved','spam'=>'Spam'] as $value => $label): ?><option value="<?= e($value) ?>" <?= ($statusFilter ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
      <button class="btn btn-outline-success">Apply</button>
    </form>
  </div>
  <?php if ($message = flash('success')): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif ?>
  <?php if ($message = flash('error')): ?><div class="alert alert-danger" role="alert"><?= e($message) ?></div><?php endif ?>
  <div class="bg-white rounded-4 shadow-sm overflow-hidden"><div class="table-responsive">
    <table class="table align-middle mb-0"><thead class="table-light"><tr><th scope="col">Date</th><th scope="col">Enquirer</th><th scope="col">Property</th><th scope="col">Message</th><th scope="col">Status</th></tr></thead><tbody>
      <?php foreach ($items as $item): ?><tr>
        <td class="text-nowrap"><?= e((string)$item['created_at']) ?></td>
        <td><?= e($item['name']) ?><div class="small"><a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a></div><?php if ($item['phone']): ?><div class="small"><?= e($item['phone']) ?></div><?php endif ?></td>
        <td><?php if ($item['property_title']): ?><a href="/admin/properties/<?= (int)$item['property_id'] ?>/edit"><?= e($item['property_title']) ?></a><?php else: ?>General enquiry<?php endif ?></td>
        <td class="enquiry-message"><?= e($item['message']) ?></td>
        <td><form method="post" action="/admin/enquiries/<?= (int)$item['id'] ?>/status" class="d-flex flex-column gap-2">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="return_status" value="<?= e($statusFilter ?? '') ?>">
          <label class="visually-hidden" for="enquiry-status-<?= (int)$item['id'] ?>">Status for <?= e($item['name']) ?>'s enquiry</label>
          <select class="form-select form-select-sm" id="enquiry-status-<?= (int)$item['id'] ?>" name="status"><?php foreach (['new'=>'New','in_progress'=>'In progress','resolved'=>'Resolved','spam'=>'Spam'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $item['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select>
          <button class="btn btn-sm btn-outline-success">Update</button>
        </form></td>
      </tr><?php endforeach ?>
      <?php if (!$items): ?><tr><td colspan="5" class="text-center py-5 text-muted-strong">No enquiries match this filter.</td></tr><?php endif ?>
    </tbody></table>
  </div></div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
