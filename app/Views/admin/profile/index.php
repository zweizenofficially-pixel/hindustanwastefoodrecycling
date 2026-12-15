<h1 class="mb-4"><?= e($title) ?></h1>
<form class="panel" method="post" action="<?= site_url('admin/profile') ?>" autocomplete="off" style="max-width: 640px"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="<?= e(old('name', $user['name'])) ?>" maxlength="120" required></div>
  <div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="<?= e($user['email']) ?>" disabled><div class="form-text">Ask a Super Admin to change your sign-in email.</div></div>
  <div class="row g-3 mb-3">
    <div class="col-md-6"><label class="form-label" for="new_password">New password</label><input class="form-control" type="password" id="new_password" name="new_password" minlength="10" autocomplete="new-password"><div class="form-text">Leave empty to keep your password.</div></div>
    <div class="col-md-6"><label class="form-label" for="new_password_confirm">Repeat new password</label><input class="form-control" type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password"></div>
  </div>
  <div class="mb-3"><label class="form-label" for="current_password">Current password (required to save)</label><input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
  <button class="btn btn-primary" type="submit">Save profile</button>
</form>
