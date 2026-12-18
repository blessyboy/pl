<?php $title = 'Activity logs'; $activeAdminNav = 'activity-logs'; require APP_ROOT . '/views/layout/admin-shell-start.php'; ?>
<div class="container py-4 py-lg-5 staff-users-page">
  <header class="staff-users-heading"><h1 class="h2 mb-1">Activity logs</h1><p class="text-muted-strong mb-0">Recent property changes recorded by the existing audit history.</p></header>
  <section class="menu-admin-panel staff-users-card" aria-labelledby="activity-list-title">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 id="activity-list-title" class="h5 mb-0">Property activity</h2><span class="small text-muted-strong"><?= (int)$totalCount ?> record<?= (int)$totalCount === 1 ? '' : 's' ?></span></div>
    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th scope="col">Date</th><th scope="col">Property</th><th scope="col">Staff member</th><th scope="col">Activity</th><th scope="col">Status change</th><th scope="col">Changed fields</th></tr></thead><tbody>
      <?php foreach ($items as $item): ?><tr>
        <td class="text-nowrap"><?= e(date('M j, Y H:i', strtotime((string)$item['created_at']))) ?></td>
        <td><?php if ($item['property_id']): ?><a href="/admin/properties/<?= (int)$item['property_id'] ?>/edit"><?= e($item['property_title']) ?></a><?php else: ?><?= e($item['property_title']) ?><?php endif ?></td>
        <td class="text-break"><?= e($item['actor_email']) ?></td>
        <td><strong><?= e(ucfirst(str_replace('_', ' ', (string)$item['action']))) ?></strong><div class="small text-muted-strong"><?= e($item['summary']) ?></div></td>
        <td><?= $item['from_status'] || $item['to_status'] ? e((string)($item['from_status'] ?: '—') . ' → ' . (string)($item['to_status'] ?: '—')) : '—' ?></td>
        <td><?= $item['changed_fields'] ? e(implode(', ', $item['changed_fields'])) : '—' ?></td>
      </tr><?php endforeach ?>
      <?php if (!$items): ?><tr><td colspan="6" class="text-center text-muted-strong py-5">No property activity has been recorded yet.</td></tr><?php endif ?>
    </tbody></table></div>
    <?php if ($totalPages > 1): ?><nav class="mt-3" aria-label="Activity log pages"><ul class="pagination pagination-sm mb-0"><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?= $i === (int)$page ? 'active' : '' ?>"><a class="page-link" href="/admin/activity-logs?page=<?= $i ?>" <?= $i === (int)$page ? 'aria-current="page"' : '' ?>><?= $i ?></a></li><?php endfor ?></ul></nav><?php endif ?>
  </section>
</div>
<?php require APP_ROOT . '/views/layout/admin-shell-end.php'; ?>
