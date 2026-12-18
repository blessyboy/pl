<?php $title = 'Activity logs'; $activeAdminNav = 'activity-logs'; require APP_ROOT . '/views/layout/admin-shell-start.php'; $logsAvailable = $logsAvailable ?? true; ?>
<div class="container py-4 py-lg-5 staff-users-page">
  <header class="staff-users-heading"><h1 class="h2 mb-1">Activity logs</h1><p class="text-muted-strong mb-0">Page visits and completed actions across the public website and admin dashboard.</p></header>
  <?php if (!$logsAvailable): ?><div class="alert alert-warning" role="status">Activity tracking is not enabled yet. Apply <code>database/migrations/008_activity_logs.sql</code> to start recording events.</div><?php endif ?>
  <section class="menu-admin-panel staff-users-card" aria-labelledby="activity-list-title">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 id="activity-list-title" class="h5 mb-0">Recent activity</h2><span class="small text-muted-strong"><?= (int)$totalCount ?> record<?= (int)$totalCount === 1 ? '' : 's' ?></span></div>
    <div class="table-responsive"><table class="table align-middle mb-0 activity-log-table"><thead><tr><th scope="col">Date and time</th><th scope="col">User / Visitor</th><th scope="col">Area</th><th scope="col">Activity</th><th scope="col">Page / Record</th><th scope="col">Details</th></tr></thead><tbody>
      <?php foreach ($items as $event): ?><tr>
        <td class="text-nowrap"><?= e(date('M j, Y g:i:s A', strtotime((string)$event['created_at']))) ?></td>
        <td><?php if ($event['actor_user_id'] !== null): ?><strong><?= e($event['actor_name'] ?: 'Staff user') ?></strong><div class="small text-muted-strong">User #<?= (int)$event['actor_user_id'] ?></div><?php else: ?><strong>Visitor</strong><div class="small text-muted-strong">Session <?= e(substr((string)$event['visitor_session_id'], 0, 8)) ?></div><?php endif ?></td>
        <td><span class="badge text-bg-<?= $event['area'] === 'backend' ? 'primary' : 'secondary' ?>"><?= e(ucfirst((string)$event['area'])) ?></span></td>
        <td><strong><?= e(ucwords(str_replace(['.', '_', '-'], ' ', (string)$event['event_type']))) ?></strong><div class="small text-muted-strong"><?= e($event['summary']) ?></div></td>
        <td><code><?= e($event['page_path']) ?></code><?php if ($event['entity_type']): ?><div class="small text-muted-strong"><?= e(ucfirst((string)$event['entity_type'])) ?><?= $event['entity_id'] ? ' #' . e((string)$event['entity_id']) : '' ?></div><?php endif ?></td>
        <td><?php if ($event['details']): ?><?php foreach ($event['details'] as $key => $value): ?><div class="small"><strong><?= e(ucwords(str_replace(['_', '-'], ' ', (string)$key))) ?>:</strong> <?= e(is_scalar($value) ? (string)$value : '') ?></div><?php endforeach ?><?php else: ?>—<?php endif ?></td>
      </tr><?php endforeach ?>
      <?php if (!$items): ?><tr><td colspan="6" class="text-center text-muted-strong py-5"><?= $logsAvailable ? 'No activity has been recorded yet.' : 'No activity records are available until logging is enabled.' ?></td></tr><?php endif ?>
    </tbody></table></div>
    <?php if ($totalPages > 1): ?><nav class="mt-3" aria-label="Activity log pages"><ul class="pagination pagination-sm mb-0"><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?= $i === (int)$page ? 'active' : '' ?>"><a class="page-link" href="/admin/activity-logs?page=<?= $i ?>" <?= $i === (int)$page ? 'aria-current="page"' : '' ?>><?= $i ?></a></li><?php endfor ?></ul></nav><?php endif ?>
  </section>
  <p class="small text-muted-strong mt-3 mb-0">Guest visits use a random session identifier. Query strings, form contents, IP addresses, and passwords are not included in the activity log.</p>
</div>
<?php require APP_ROOT . '/views/layout/admin-shell-end.php'; ?>
