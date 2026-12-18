<?php
$title = 'Users Management';
$activeAdminNav = 'users';
require APP_ROOT . '/views/layout/admin-shell-start.php';
$createValues = $createValues ?? [];
$createErrors = $createErrors ?? [];
$assignableRoles = $assignableRoles ?? StaffUserRepository::assignableRoles($staff);
$namesSchemaReady = $namesSchemaReady ?? true;
$lastLoginSchemaReady = $lastLoginSchemaReady ?? true;
$editingUser = $editingUser ?? null;
$isEditModalOpen = is_array($editingUser);
$formValues = array_merge(['first_name' => '', 'last_name' => '', 'email' => ''], $createValues);
$editValues = array_merge(['first_name' => $editingUser['first_name'] ?? '', 'last_name' => $editingUser['last_name'] ?? '', 'email' => $editingUser['email'] ?? ''], $isEditModalOpen ? $createValues : []);
?>
<div class="container py-4 py-lg-5 staff-users-page">
  <header class="staff-users-heading"><h1 class="h2 mb-1">Users Management</h1><p class="text-muted-strong mb-0">Create staff accounts and manage their backend access.</p></header>
  <?php if ($message = flash('success')): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif ?>
  <?php if ($message = flash('error')): ?><div class="alert alert-danger" role="alert"><?= e($message) ?></div><?php endif ?>
  <?php if (!$lastLoginSchemaReady): ?><div class="alert alert-warning" role="status">Last Login tracking is not enabled yet. Import <code>database/migrations/007_user_last_login.sql</code> to record future sign-ins. Earlier login times cannot be recovered.</div><?php endif ?>
  <section class="menu-admin-panel staff-users-card mb-4" aria-labelledby="create-user-title">
    <h2 id="create-user-title" class="h5 staff-users-card-title">Create Staff Account</h2>
    <?php if (!$namesSchemaReady): ?><div class="alert alert-warning" role="alert">Staff name fields are not yet available in the database. Apply <code>database/migrations/006_staff_user_names.sql</code> to enable account creation.</div><?php endif ?>
    <?php if ($createErrors && !$isEditModalOpen): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($createErrors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <form method="post" action="/admin/users/create" class="staff-create-form" data-staff-create-form>
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div class="staff-create-field"><label class="form-label" for="staff-first-name">First name</label><input class="form-control" id="staff-first-name" name="first_name" type="text" maxlength="100" autocomplete="given-name" value="<?= e($formValues['first_name']) ?>" required></div>
      <div class="staff-create-field"><label class="form-label" for="staff-last-name">Last name</label><input class="form-control" id="staff-last-name" name="last_name" type="text" maxlength="100" autocomplete="family-name" value="<?= e($formValues['last_name']) ?>" required></div>
      <div class="staff-create-field"><label class="form-label" for="staff-email">Email address</label><input class="form-control" id="staff-email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= e($formValues['email']) ?>" required></div>
      <div class="staff-create-field"><label class="form-label" for="staff-role">Role</label><select class="form-select" id="staff-role" name="role" required><?php foreach ($assignableRoles as $role): ?><option value="<?= e($role) ?>" <?= ($createValues['role'] ?? 'editor') === $role ? 'selected' : '' ?>><?= $role === 'admin' ? 'Administrator' : 'Editor' ?></option><?php endforeach ?></select></div>
      <div class="staff-create-field"><label class="form-label" for="staff-password">Initial password</label><div class="staff-password-control"><input class="form-control" id="staff-password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="staff-password-help" required><button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="staff-password" aria-pressed="false">Show</button></div><div class="form-text" id="staff-password-help">Use at least 12 characters (maximum 72 bytes). The password is stored securely and must be shared with the user through a secure channel.</div></div>
      <div class="staff-create-action"><button class="btn btn-success" type="submit" data-create-submit <?= !$namesSchemaReady ? 'disabled' : '' ?>>Create Staff Account</button></div>
    </form>
  </section>
  <section class="menu-admin-panel staff-users-card" aria-labelledby="staff-list-title">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 id="staff-list-title" class="h5 mb-0">Staff Accounts</h2><span class="small text-muted-strong"><?= count($users) ?> account<?= count($users) === 1 ? '' : 's' ?></span></div>
    <div class="table-responsive staff-users-table-wrap"><table class="table align-middle mb-0 staff-users-table"><thead><tr><th scope="col">First Name</th><th scope="col">Last Name</th><th scope="col">Email Address</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Created Date</th><th scope="col">Last Login</th><th scope="col">Update Access</th><th scope="col" class="staff-actions-heading">Actions</th></tr></thead><tbody>
      <?php foreach ($users as $user): ?><tr>
        <td><?= e($user['first_name'] ?? '') ?: '—' ?></td>
        <td><?= e($user['last_name'] ?? '') ?: '—' ?></td>
        <td class="text-break"><?= e($user['email']) ?><?= (int)$user['id'] === (int)$staff['id'] ? ' <span class="badge text-bg-light">You</span>' : '' ?></td>
        <td><?= $user['role'] === 'admin' ? 'Administrator' : 'Editor' ?></td>
        <td><span class="badge text-bg-<?= (int)$user['is_active'] === 1 ? 'success' : 'secondary' ?>"><?= (int)$user['is_active'] === 1 ? 'Active' : 'Deactivated' ?></span></td>
        <td><?= e(date('M j, Y', strtotime((string)$user['created_at']))) ?></td>
        <td class="text-nowrap"><?= !empty($user['last_login']) ? e(date('M j, Y g:i A', strtotime((string)$user['last_login']))) : '<span class="text-muted-strong">Not recorded</span>' ?></td>
        <td><form id="staff-access-<?= (int)$user['id'] ?>" method="post" action="/admin/users/access" class="staff-access-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><label class="visually-hidden" for="role-<?= (int)$user['id'] ?>">Role for <?= e($user['email']) ?></label><select class="form-select form-select-sm staff-role-select" id="role-<?= (int)$user['id'] ?>" name="role" <?= (int)$user['id'] === (int)$staff['id'] ? 'disabled' : '' ?>><?php foreach ($assignableRoles as $role): ?><option value="<?= e($role) ?>" <?= $user['role'] === $role ? 'selected' : '' ?>><?= $role === 'admin' ? 'Administrator' : 'Editor' ?></option><?php endforeach ?></select><label class="staff-active-toggle" for="active-<?= (int)$user['id'] ?>"><input id="active-<?= (int)$user['id'] ?>" type="checkbox" name="is_active" value="1" <?= (int)$user['is_active'] === 1 ? 'checked' : '' ?> <?= (int)$user['id'] === (int)$staff['id'] ? 'disabled' : '' ?>> <span>Active</span></label></form></td>
        <td class="staff-actions-cell"><div class="staff-row-actions"><button class="btn btn-sm btn-outline-success" type="submit" form="staff-access-<?= (int)$user['id'] ?>" <?= (int)$user['id'] === (int)$staff['id'] ? 'disabled title="You cannot change your own role or account status."' : '' ?>>Save</button><button class="btn btn-sm btn-outline-secondary" type="button" data-user-edit data-user-id="<?= (int)$user['id'] ?>" data-first-name="<?= e($user['first_name'] ?? '') ?>" data-last-name="<?= e($user['last_name'] ?? '') ?>" data-email="<?= e($user['email']) ?>" aria-label="Edit account for <?= e($user['email']) ?>">Edit</button></div><?php if ((int)$user['id'] === (int)$staff['id']): ?><span class="staff-self-access-note">Your access is protected</span><?php endif ?></td>
      </tr><?php endforeach ?>
      <?php if (!$users): ?><tr><td colspan="9" class="text-center text-muted-strong py-4">No staff accounts yet.</td></tr><?php endif ?>
    </tbody></table></div>
  </section>
  <dialog class="staff-edit-dialog" aria-labelledby="staff-edit-title" data-user-edit-dialog <?= $isEditModalOpen ? 'data-auto-open="true"' : '' ?>>
    <div class="staff-edit-dialog-head"><div><h2 id="staff-edit-title" class="h5 mb-1">Edit Staff Account</h2><p class="small text-muted-strong mb-0">Update the user’s name and email address.</p></div><button class="staff-edit-close" type="button" data-user-edit-close aria-label="Close edit dialog">×</button></div>
    <?php if ($createErrors && $isEditModalOpen): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($createErrors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <form method="post" action="/admin/users/profile" class="staff-edit-form" data-staff-edit-form>
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)($editingUser['id'] ?? 0) ?>" data-edit-user-id>
      <div class="staff-edit-field"><label class="form-label" for="edit-first-name">First name</label><input class="form-control" id="edit-first-name" name="first_name" maxlength="100" autocomplete="given-name" value="<?= $isEditModalOpen ? e($editValues['first_name']) : '' ?>" required data-edit-first-name></div>
      <div class="staff-edit-field"><label class="form-label" for="edit-last-name">Last name</label><input class="form-control" id="edit-last-name" name="last_name" maxlength="100" autocomplete="family-name" value="<?= $isEditModalOpen ? e($editValues['last_name']) : '' ?>" required data-edit-last-name></div>
      <div class="staff-edit-field staff-edit-email"><label class="form-label" for="edit-email">Email address</label><input class="form-control" id="edit-email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= $isEditModalOpen ? e($editValues['email']) : '' ?>" required data-edit-email></div>
      <div class="staff-edit-actions"><button class="btn btn-success" type="submit" data-edit-submit <?= !$namesSchemaReady ? 'disabled' : '' ?>>Save Changes</button><button class="btn btn-outline-secondary" type="button" data-user-edit-close>Cancel</button></div>
    </form>
  </dialog>
  <section class="staff-role-help mt-4" aria-labelledby="role-help-title"><h2 id="role-help-title" class="h6">Role access</h2><p class="mb-2"><strong>Administrator:</strong> manage staff accounts and all backend content, including publishing property status changes and deleting menu items.</p><p class="mb-0"><strong>Editor:</strong> manage properties as drafts or pending review, media, enquiries, and navigation menus. Editors cannot publish or reject properties, change the status of published properties, delete menu items, or manage staff accounts.</p></section>
</div>
<script src="/assets/users-management.js?v=1" defer></script>
<?php require APP_ROOT . '/views/layout/admin-shell-end.php'; ?>
