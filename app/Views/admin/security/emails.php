<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Every email the website tried to send: enquiry notifications and security alerts. Message bodies are not stored.</p></div>
  <div class="head-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/settings/smtp') ?>">Email settings</a></div>
</div>
<?= view('admin/security/_nav') ?>
<?php if (! $smtp): ?><div class="alert alert-warning">SMTP is not configured, so emails are skipped. Fill in Settings > Email (SMTP).</div><?php endif ?>
<form class="mb-3 d-flex gap-2 align-items-end" method="get">
  <div><label class="form-label small" for="e-status">Result</label><select class="form-select form-select-sm" id="e-status" name="status"><option value="">All</option><?php foreach (['sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Skipped (SMTP not set up)'] as $v => $l): ?><option value="<?= $v ?>"<?= $status === $v ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
  <button class="btn btn-primary btn-sm" type="submit">Filter</button>
</form>
<div class="table-responsive panel p-0">
  <table class="table table-admin align-middle mb-0">
    <thead><tr><th>When</th><th>To</th><th>Subject</th><th>Result</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td class="small text-nowrap"><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></td><td class="small text-break"><?= e($r['to_email']) ?></td><td class="small"><?= e($r['subject']) ?></td>
        <td class="small"><span class="badge <?= ['sent' => 'text-bg-success', 'failed' => 'text-bg-danger'][$r['status']] ?? 'text-bg-secondary' ?>"><?= e(ucfirst($r['status'])) ?></span><?php if ($r['error']): ?><div class="text-muted text-break"><?= e(mb_strimwidth($r['error'], 0, 160, '...')) ?></div><?php endif ?></td></tr>
    <?php endforeach ?>
    <?php if (! $rows): ?><tr><td colspan="4" class="text-muted">No emails recorded yet.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
<div class="mt-3"><?= $pager->links('default', 'bootstrap') ?></div>
