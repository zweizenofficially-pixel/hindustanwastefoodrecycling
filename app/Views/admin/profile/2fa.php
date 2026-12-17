<div class="admin-page-head"><div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Sign-in then needs your password and a 6-digit code from an authenticator app on your phone (Google Authenticator, Microsoft Authenticator, Authy). A stolen password alone is not enough.</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/profile') ?>">My profile</a></div>

<div class="panel mb-3 d-flex align-items-center gap-3" style="max-width:760px">
  <span class="kpi-ico <?= $enabled ? 'text-success' : 'text-warning' ?>"><?= admin_icon('shield') ?></span>
  <div><strong>Two-factor sign-in is <?= $enabled ? 'on' : 'off' ?></strong>
    <?php if ($enabled): ?><div class="small text-muted"><?= (int) $remaining ?> unused recovery code<?= $remaining === 1 ? '' : 's' ?> left.</div><?php endif ?></div>
</div>

<?php if ($newCodes): ?>
<div class="panel mb-3 border-warning" style="max-width:760px">
  <h2 class="h6">Your recovery codes: save them now</h2>
  <p class="small text-muted">Each code works once if you lose your phone. Keep them in a password manager or print them. They are not shown again.</p>
  <div class="row g-2 font-monospace">
    <?php foreach ($newCodes as $c): ?><div class="col-6 col-md-3"><div class="border rounded text-center py-2"><?= e($c) ?></div></div><?php endforeach ?>
  </div>
</div>
<?php endif ?>

<?php if (! $enabled && $setup): ?>
<div class="panel" style="max-width:760px">
  <h2 class="h6 mb-3">Set up your authenticator app</h2>
  <div class="row g-4">
    <div class="col-md-auto text-center">
      <?php if ($setup['qr'] !== ''): ?><div class="bg-white border rounded p-2 d-inline-block" role="img" aria-label="QR code for your authenticator app"><?= $setup['qr'] ?></div><?php else: ?><p class="small text-muted">QR code unavailable: enter the key manually.</p><?php endif ?>
      <div class="small text-muted mt-2">1. Scan with your app</div>
    </div>
    <div class="col-md">
      <label class="form-label" for="totp-secret">Can't scan? Enter this key manually</label>
      <input class="form-control font-monospace mb-1" id="totp-secret" readonly value="<?= e(trim(chunk_split($setup['secret'], 4, ' '))) ?>">
      <div class="form-text mb-3">Time-based, 6 digits, 30 seconds.</div>
      <form method="post" action="<?= site_url('admin/profile/2fa/enable') ?>"><?= csrf_field() ?>
        <label class="form-label" for="code">2. Enter the 6-digit code the app shows</label>
        <div class="d-flex gap-2"><input class="form-control font-monospace text-center" style="max-width:12rem" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required>
          <button class="btn btn-primary" type="submit">Verify and turn on</button></div>
        <div class="form-text">This setup expires in 15 minutes. You get 8 one-time recovery codes after turning it on.</div>
      </form>
    </div>
  </div>
</div>
<?php elseif (! $enabled): ?>
<div class="panel" style="max-width:760px">
  <p class="mb-3">Takes about a minute. Install an authenticator app on your phone first.</p>
  <form method="post" action="<?= site_url('admin/profile/2fa/start') ?>"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Set up two-factor sign-in</button></form>
</div>
<?php else: ?>
<div class="row g-3" style="max-width:760px">
  <div class="col-md-6"><div class="panel h-100">
    <h2 class="h6">New recovery codes</h2><p class="small text-muted">Creates 8 new codes; the old ones stop working.</p>
    <form method="post" action="<?= site_url('admin/profile/2fa/recovery') ?>"><?= csrf_field() ?>
      <label class="form-label" for="rc-code">Current code from your app</label>
      <input class="form-control font-monospace mb-2" id="rc-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required>
      <button class="btn btn-outline-primary w-100" type="submit">Create new codes</button></form>
  </div></div>
  <div class="col-md-6"><div class="panel h-100">
    <h2 class="h6">Turn off two-factor sign-in</h2><p class="small text-muted">Not recommended. Needs your password and a current code (or a recovery code).</p>
    <form method="post" action="<?= site_url('admin/profile/2fa/disable') ?>" data-confirm="Turn off two-factor sign-in for your account?"><?= csrf_field() ?>
      <label class="form-label" for="pw">Current password</label><input class="form-control mb-2" type="password" id="pw" name="current_password" autocomplete="current-password" required>
      <label class="form-label" for="off-code">Code</label><input class="form-control font-monospace mb-2" id="off-code" name="code" maxlength="16" autocomplete="one-time-code" required>
      <button class="btn btn-outline-danger w-100" type="submit">Turn off</button></form>
  </div></div>
</div>
<?php endif ?>
