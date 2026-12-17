<?php
$v      = static fn (string $f) => old($f, $user[$f] ?? '');
$self   = $user['id'] !== null && (int) $user['id'] === (int) session('admin_id');
$picked = old('roles', $userRoles);
?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Sign-in email, password, status and roles.</p></div>
  <div class="head-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/users') ?>">← Users</a></div>
</div>
<form class="panel" method="post" action="<?= site_url($user['id'] ? 'admin/users/' . $user['id'] : 'admin/users') ?>" autocomplete="off"><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="<?= e($v('name')) ?>" maxlength="120" required></div>
    <div class="col-md-6"><label class="form-label" for="email">Email (sign-in)</label><input class="form-control" type="email" id="email" name="email" value="<?= e($v('email')) ?>" maxlength="190" required></div>
    <div class="col-md-6"><label class="form-label" for="password"><?= $user['id'] ? 'New password (leave empty to keep)' : 'Password' ?></label><input class="form-control" type="password" id="password" name="password" minlength="10" autocomplete="new-password"<?= $user['id'] ? '' : ' required' ?>><div class="form-text">At least 10 characters.</div></div>
    <div class="col-md-6"><label class="form-label" for="password_confirm">Repeat password</label><input class="form-control" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"></div>
    <div class="col-md-6">
      <fieldset><legend class="form-label fs-6">Roles</legend>
        <?php foreach ($roles as $id => $name): ?>
          <div class="form-check"><input class="form-check-input" type="checkbox" id="role<?= $id ?>" name="roles[]" value="<?= $id ?>"<?= in_array($id, array_map('intval', (array) $picked), true) ? ' checked' : '' ?>><label class="form-check-label" for="role<?= $id ?>"><?= e($name) ?></label></div>
        <?php endforeach ?>
        <div class="form-text">See <a href="<?= site_url('admin/roles') ?>">Roles</a> for what each role can do.</div>
      </fieldset>
    </div>
    <div class="col-md-6"><label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status"<?= $self ? ' disabled' : '' ?>>
        <option value="active"<?= $v('status') === 'active' ? ' selected' : '' ?>>Active</option>
        <option value="disabled"<?= $v('status') === 'disabled' ? ' selected' : '' ?>>Disabled (cannot sign in)</option>
      </select>
      <?php if ($self): ?><input type="hidden" name="status" value="active"><div class="form-text">You cannot disable your own account.</div><?php endif ?>
    </div>
  </div>
  <button class="btn btn-primary mt-4" type="submit">Save user</button>
</form>
<?php if ($user['id'] && ! $self): ?>
  <form class="mt-3" method="post" action="<?= site_url('admin/users/' . $user['id'] . '/delete') ?>" data-confirm="Delete <?= e($user['name']) ?>? They will no longer be able to sign in."><?= csrf_field() ?><button class="btn btn-link text-danger p-0" type="submit">Delete user</button></form>
<?php endif ?>
