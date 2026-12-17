<?php use App\Controllers\Admin\Security; ?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Blocked addresses get a "403 Access denied" page on every URL. Trusted addresses are still logged but never blocked. Your IP: <span class="font-monospace"><?= e($myIp) ?></span></p></div>
</div>
<?= view('admin/security/_nav') ?>
<div class="row g-3 mb-3">
  <div class="col-lg-6"><form class="panel h-100" method="post" action="<?= site_url('admin/security/bans') ?>"><?= csrf_field() ?>
    <h2 class="h6">Block an IP address</h2>
    <div class="row g-2">
      <div class="col-sm-7"><label class="form-label small" for="ban-ip">IP address</label><input class="form-control form-control-sm font-monospace" id="ban-ip" name="ip" value="<?= e($prefill) ?>" maxlength="64" required></div>
      <div class="col-sm-5"><label class="form-label small" for="ban-min">For</label><select class="form-select form-select-sm" id="ban-min" name="minutes"><?php foreach (Security::BAN_DURATIONS as $m => $l): ?><option value="<?= $m ?>"<?= $m === 1440 ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></div>
      <div class="col-12"><label class="form-label small" for="ban-reason">Reason (optional)</label><input class="form-control form-control-sm" id="ban-reason" name="reason" maxlength="200"></div>
      <div class="col-12 form-check ms-1"><input class="form-check-input" type="checkbox" id="ban-self" name="confirm_self" value="1"><label class="form-check-label small" for="ban-self">I understand this may be my own IP</label></div>
      <div class="col-12"><button class="btn btn-danger btn-sm" type="submit">Block IP</button></div>
    </div>
  </form></div>
  <div class="col-lg-6"><form class="panel h-100" method="post" action="<?= site_url('admin/security/rules') ?>"><?= csrf_field() ?>
    <h2 class="h6">Add an allow or deny rule</h2>
    <div class="row g-2">
      <div class="col-sm-7"><label class="form-label small" for="r-ip">IP or IPv4 range</label><input class="form-control form-control-sm font-monospace" id="r-ip" name="ip_or_cidr" placeholder="203.0.113.0/24" maxlength="64" required></div>
      <div class="col-sm-5"><label class="form-label small" for="r-type">Type</label><select class="form-select form-select-sm" id="r-type" name="type"><option value="allow">Trusted (never block)</option><option value="deny">Deny (always block)</option></select></div>
      <div class="col-12"><label class="form-label small" for="r-note">Note (optional)</label><input class="form-control form-control-sm" id="r-note" name="note" maxlength="200" placeholder="Office network"></div>
      <div class="col-12 form-check ms-1"><input class="form-check-input" type="checkbox" id="r-self" name="confirm_self" value="1"><label class="form-check-label small" for="r-self">I understand a deny rule may include my own IP</label></div>
      <div class="col-12"><button class="btn btn-primary btn-sm" type="submit">Add rule</button></div>
    </div>
  </form></div>
</div>

<div class="panel p-0 mb-3"><h2 class="h6 p-3 mb-0">Blocked now (<?= count($active) ?>)</h2>
  <div class="table-responsive"><table class="table table-admin align-middle mb-0">
    <thead><tr><th>IP</th><th>Reason</th><th>Until</th><th>Refused requests</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($active as $b): ?>
      <tr><td class="font-monospace small"><a href="<?= site_url('admin/security/events?ip=' . urlencode($b['ip'])) ?>"><?= e($b['ip']) ?></a><div class="text-muted"><?= e($b['source'] === 'manual' ? 'manual' : 'automatic') ?><?= (int) $b['block_count'] > 1 ? ', blocked ' . (int) $b['block_count'] . ' times' : '' ?></div></td>
        <td class="small"><?= e($b['reason'] ?? '') ?></td>
        <td class="small text-nowrap"><?= $b['expires_at'] ? e(date('d M Y, H:i', strtotime($b['expires_at']))) : 'Permanent' ?></td>
        <td><?= (int) $b['hits'] ?></td>
        <td class="text-end"><div class="d-inline-flex gap-1 flex-wrap justify-content-end">
          <form class="d-flex gap-1" method="post" action="<?= site_url('admin/security/bans/' . $b['id'] . '/extend') ?>"><?= csrf_field() ?><select class="form-select form-select-sm" name="minutes" aria-label="Extend by"><?php foreach (Security::BAN_DURATIONS as $m => $l): ?><option value="<?= $m ?>"><?= e($m ? '+' . $l : $l) ?></option><?php endforeach ?></select><button class="btn btn-outline-secondary btn-sm" type="submit">Extend</button></form>
          <form method="post" action="<?= site_url('admin/security/bans/' . $b['id'] . '/unban') ?>"><?= csrf_field() ?><button class="btn btn-outline-success btn-sm" type="submit">Unblock</button></form>
        </div></td></tr>
    <?php endforeach ?>
    <?php if (! $active): ?><tr><td colspan="5" class="text-muted small">No IP addresses are blocked.</td></tr><?php endif ?>
    </tbody></table></div>
</div>

<div class="panel p-0 mb-3"><h2 class="h6 p-3 mb-0">Allow and deny rules</h2>
  <div class="table-responsive"><table class="table table-admin align-middle mb-0">
    <thead><tr><th>IP or range</th><th>Type</th><th>Note</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rules as $r): ?>
      <tr><td class="font-monospace small"><?= e($r['ip_or_cidr']) ?></td><td><span class="badge <?= $r['type'] === 'allow' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= $r['type'] === 'allow' ? 'Trusted' : 'Deny' ?></span></td><td class="small"><?= e($r['note'] ?? '') ?></td>
        <td class="text-end"><form method="post" action="<?= site_url('admin/security/rules/' . $r['id'] . '/delete') ?>" data-confirm="Remove the rule for <?= e($r['ip_or_cidr']) ?>?"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm" type="submit">Remove</button></form></td></tr>
    <?php endforeach ?>
    <?php if (! $rules): ?><tr><td colspan="4" class="text-muted small">No rules yet.</td></tr><?php endif ?>
    </tbody></table></div>
</div>

<?php if ($expired): ?>
<div class="panel p-0"><h2 class="h6 p-3 mb-0">Recently expired blocks</h2>
  <table class="table table-admin align-middle mb-0"><tbody>
    <?php foreach ($expired as $b): ?><tr><td class="font-monospace small"><?= e($b['ip']) ?></td><td class="small"><?= e($b['reason'] ?? '') ?></td><td class="small text-nowrap">ended <?= e(date('d M Y, H:i', strtotime($b['expires_at']))) ?></td></tr><?php endforeach ?>
  </tbody></table></div>
<?php endif ?>
