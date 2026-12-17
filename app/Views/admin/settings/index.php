<?php use App\Controllers\Admin\Settings as S; ?>
<h1 class="mb-3"><?= e($title) ?></h1>
<p class="text-muted">These values appear across the website (header, footer, contact page, WhatsApp button). Leave a field empty rather than entering details you have not confirmed.</p>
<form method="post" action="<?= site_url('admin/settings') ?>" autocomplete="off"><?= csrf_field() ?>
  <?php foreach (S::GROUPS as $group => $groupLabel): ?>
    <fieldset class="panel mb-4" id="<?= e($group) ?>">
      <legend class="h5"><?= e($groupLabel) ?></legend>
      <div class="row g-3">
        <?php foreach (S::FIELDS as $key => [$g, $label, , $help]): ?>
          <?php if ($g !== $group) { continue; } ?>
          <?php $long = in_array($key, ['whatsapp_message', 'address', 'chat_greeting'], true); ?>
          <div class="<?= $long ? 'col-12' : 'col-md-6' ?>">
            <label class="form-label" for="<?= $key ?>"><?= e($label) ?></label>
            <?php if (in_array($key, S::SECRETS, true)): ?>
              <input class="form-control" type="password" id="<?= $key ?>" name="<?= $key ?>" autocomplete="new-password" placeholder="<?= ($values[$key] ?? '') !== '' ? '•••••••• (saved)' : 'Not set' ?>">
              <?php if (($values[$key] ?? '') !== ''): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="smtp_pass_clear" name="smtp_pass_clear" value="1"><label class="form-check-label small" for="smtp_pass_clear">Remove the saved password</label></div><?php endif ?>
            <?php elseif (in_array($key, S::BOOLS, true)): ?>
              <?php $v = old($key, $values[$key] ?? '1'); ?>
              <select class="form-select" id="<?= $key ?>" name="<?= $key ?>"><option value="1"<?= $v === '1' ? ' selected' : '' ?>>Yes</option><option value="0"<?= $v === '0' ? ' selected' : '' ?>>No</option></select>
            <?php elseif ($long): ?>
              <textarea class="form-control" id="<?= $key ?>" name="<?= $key ?>" rows="2"><?= e(old($key, $values[$key] ?? '')) ?></textarea>
            <?php else: ?>
              <input class="form-control" id="<?= $key ?>" name="<?= $key ?>" value="<?= e(old($key, $values[$key] ?? '')) ?>">
            <?php endif ?>
            <?php if ($help): ?><div class="form-text"><?= e($help) ?></div><?php endif ?>
          </div>
        <?php endforeach ?>
      </div>
    </fieldset>
  <?php endforeach ?>
  <button class="btn btn-primary" type="submit">Save settings</button>
</form>
