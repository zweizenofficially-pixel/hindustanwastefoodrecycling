<?php use App\Controllers\Admin\Settings as S; [$tabLabel, $tabIcon, $tabIntro] = S::TABS[$tab]; ?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">These values appear across the website. Leave a field empty rather than entering details you have not confirmed.</p></div>
</div>
<div class="row g-3">
  <div class="col-lg-3">
    <nav class="settings-tabs panel p-2" aria-label="Settings sections">
      <?php foreach (S::TABS as $key => [$label, $icon]): ?>
        <a class="settings-tab<?= $key === $tab ? ' active' : '' ?>" href="<?= site_url('admin/settings/' . $key) ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= admin_icon($icon) ?><span><?= e($label) ?></span></a>
      <?php endforeach ?>
    </nav>
  </div>
  <div class="col-lg-9">
    <form class="panel p-0 settings-card" method="post" action="<?= site_url('admin/settings/' . $tab) ?>" autocomplete="off"><?= csrf_field() ?>
      <div class="settings-card-head"><span class="kpi-ico"><?= admin_icon($tabIcon) ?></span><div><h2 class="h5 mb-0"><?= e($tabLabel) ?></h2><p class="small text-muted mb-0"><?= e($tabIntro) ?></p></div></div>
      <div class="p-3 p-md-4">
        <?php if ($tab === 'smtp' && ! $smtpOk): ?><div class="alert alert-warning small">Email is not configured yet, so enquiry notifications are not being sent. See the <a href="<?= site_url('admin/security/emails') ?>">email log</a>.</div><?php endif ?>
        <?php if ($tab === 'security'): ?><div class="alert alert-light border small mb-3">Your current IP address is <strong class="font-monospace"><?= e($myIp) ?></strong>. Attacks, blocks and rules are in the <a href="<?= site_url('admin/security') ?>">Security Center</a>.</div><?php endif ?>
        <div class="row g-3">
          <?php foreach (S::FIELDS as $key => [$g, $label, , $help]): ?>
            <?php if ($g !== $tab) { continue; } ?>
            <?php $long = in_array($key, S::LONG, true); $v = old($key, $values[$key] ?? ''); ?>
            <div class="<?= $long ? 'col-12' : 'col-md-6' ?>">
              <label class="form-label" for="<?= $key ?>"><?= e($label) ?></label>
              <?php if (in_array($key, S::SECRETS, true)): ?>
                <input class="form-control" type="password" id="<?= $key ?>" name="<?= $key ?>" autocomplete="new-password" placeholder="<?= ($values[$key] ?? '') !== '' ? '•••••••• (saved)' : 'Not set' ?>">
                <?php if (($values[$key] ?? '') !== ''): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="smtp_pass_clear" name="smtp_pass_clear" value="1"><label class="form-check-label small" for="smtp_pass_clear">Remove the saved password</label></div><?php endif ?>
              <?php elseif (in_array($key, S::BOOLS, true)): ?>
                <select class="form-select" id="<?= $key ?>" name="<?= $key ?>"><option value="1"<?= $v === '1' ? ' selected' : '' ?>>Yes</option><option value="0"<?= $v !== '1' ? ' selected' : '' ?>>No</option></select>
              <?php elseif (isset(S::CHOICES[$key])): ?>
                <select class="form-select" id="<?= $key ?>" name="<?= $key ?>"><?php foreach (S::CHOICES[$key] as $cv => $cl): ?><option value="<?= e($cv) ?>"<?= $v === $cv ? ' selected' : '' ?>><?= e($cl) ?></option><?php endforeach ?></select>
              <?php elseif ($long): ?>
                <textarea class="form-control<?= str_contains($key, 'allowlist') ? ' font-monospace' : '' ?>" id="<?= $key ?>" name="<?= $key ?>" rows="<?= str_contains($key, 'allowlist') ? 3 : 2 ?>"><?= e($v) ?></textarea>
              <?php else: ?>
                <input class="form-control" id="<?= $key ?>" name="<?= $key ?>" value="<?= e($v) ?>">
              <?php endif ?>
              <?php if ($help): ?><div class="form-text"><?= e($help) ?></div><?php endif ?>
            </div>
          <?php endforeach ?>
        </div>
      </div>
      <div class="settings-card-foot"><span class="small text-muted">Changes apply to the live site immediately.</span><button class="btn btn-primary" type="submit">Save <?= e(mb_strtolower($tabLabel)) ?></button></div>
    </form>
  </div>
</div>
