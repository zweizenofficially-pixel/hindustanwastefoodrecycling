<?php use App\Controllers\Admin\Security; use App\Libraries\SecurityLog; [$what, $explain] = Security::explain($row); ?>
<div class="admin-page-head">
  <div><h1><?= e($what) ?> <small class="text-muted fs-6">#<?= (int) $row['id'] ?></small></h1><p class="text-muted mb-0"><?= e($explain) ?></p></div>
  <div class="head-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/security/events') ?>">Back to attack log</a></div>
</div>
<?= view('admin/security/_nav') ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="panel mb-3">
      <dl class="row small mb-0">
        <dt class="col-sm-3">When</dt><dd class="col-sm-9"><?= e(date('d M Y, H:i:s', strtotime($row['created_at']))) ?></dd>
        <dt class="col-sm-3">Severity</dt><dd class="col-sm-9"><?= Security::sevBadge($row['severity']) ?> <span class="text-muted">score <?= (int) $row['score'] ?></span></dd>
        <dt class="col-sm-3">What happened</dt><dd class="col-sm-9"><?= Security::actionLabel($row['action']) ?><?= $row['status_code'] ? ' <span class="text-muted">(HTTP ' . (int) $row['status_code'] . ')</span>' : '' ?></dd>
        <dt class="col-sm-3">Rule</dt><dd class="col-sm-9"><code><?= e($row['rule']) ?></code>, found in <?= e(Security::where($row['location'])) ?></dd>
        <dt class="col-sm-3">Request</dt><dd class="col-sm-9 text-break font-monospace"><?= e(trim(($row['method'] ?? '') . ' ' . ($row['uri'] ?? ''))) ?><?= $row['query'] ? '<br>?' . e($row['query']) : '' ?></dd>
        <?php if ($row['payload_excerpt']): ?><dt class="col-sm-3">Payload</dt><dd class="col-sm-9"><pre class="small bg-light border rounded p-2 mb-0 text-wrap text-break"><?= e($row['payload_excerpt']) ?></pre></dd><?php endif ?>
        <dt class="col-sm-3">User agent</dt><dd class="col-sm-9 text-break"><?= e($row['user_agent'] ?? '') ?: '<span class="text-muted">none</span>' ?></dd>
        <?php if ($row['referer']): ?><dt class="col-sm-3">Referer</dt><dd class="col-sm-9 text-break"><?= e($row['referer']) ?></dd><?php endif ?>
      </dl>
    </div>
    <?php if ($related): ?>
    <div class="panel p-0"><h2 class="h6 p-3 mb-0">Other events from this IP</h2>
      <table class="table table-admin align-middle mb-0"><tbody>
        <?php foreach ($related as $r): ?><tr><td class="small text-nowrap"><a href="<?= site_url('admin/security/events/' . $r['id']) ?>"><?= e(date('d M, H:i', strtotime($r['created_at']))) ?></a></td><td class="small"><?= e(SecurityLog::CATEGORIES[$r['category']] ?? $r['category']) ?></td><td><?= Security::sevBadge($r['severity']) ?></td></tr><?php endforeach ?>
      </tbody></table></div>
    <?php endif ?>
  </div>
  <div class="col-lg-4">
    <div class="panel">
      <h2 class="h6">IP address</h2>
      <p class="font-monospace mb-1"><?= e($row['ip']) ?><?= $isMe ? ' <span class="badge text-bg-info">you</span>' : '' ?></p>
      <p class="small text-muted"><?= (int) $ipEvents ?> event<?= $ipEvents === 1 ? '' : 's' ?> in total. In the current window: <?= (int) $stats['high'] ?> high-risk, <?= (int) $stats['total'] ?> overall.</p>
      <?php if ($allowed): ?><p class="small"><span class="badge text-bg-success">trusted</span> On the trusted list: logged but never blocked.</p><?php endif ?>
      <?php if ($ban): ?>
        <p class="small"><span class="badge text-bg-danger">blocked</span> <?= $ban['expires_at'] ? 'until ' . e(date('d M Y, H:i', strtotime($ban['expires_at']))) : 'permanently' ?><br><span class="text-muted"><?= e($ban['reason']) ?></span></p>
        <form method="post" action="<?= site_url('admin/security/bans/' . $ban['id'] . '/unban') ?>"><?= csrf_field() ?><input type="hidden" name="back" value="admin/security/events/<?= (int) $row['id'] ?>"><button class="btn btn-outline-secondary btn-sm w-100" type="submit">Unblock</button></form>
      <?php elseif (! $isMe): ?>
        <form method="post" action="<?= site_url('admin/security/bans') ?>"><?= csrf_field() ?>
          <input type="hidden" name="ip" value="<?= e($row['ip']) ?>"><input type="hidden" name="back" value="admin/security/events/<?= (int) $row['id'] ?>">
          <label class="form-label small" for="b-min">Block this IP for</label>
          <select class="form-select form-select-sm mb-2" id="b-min" name="minutes"><?php foreach (Security::BAN_DURATIONS as $m => $l): ?><option value="<?= $m ?>"<?= $m === 1440 ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select>
          <input class="form-control form-control-sm mb-2" name="reason" maxlength="200" placeholder="Reason (optional)">
          <button class="btn btn-danger btn-sm w-100" type="submit">Block IP</button>
        </form>
      <?php endif ?>
    </div>
  </div>
</div>
