<?php use App\Controllers\Admin\Security; use App\Libraries\SecurityLog; ?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">The website firewall checks every request for attacks, logs them here and blocks repeat attackers automatically.</p></div>
  <div class="head-actions">
    <form method="post" action="<?= site_url('admin/security/check') ?>"><?= csrf_field() ?><button class="btn btn-outline-secondary btn-sm" type="submit">Run check</button></form>
    <a class="btn btn-primary btn-sm" href="<?= site_url('admin/security/events') ?>">Open attack log</a>
  </div>
</div>
<?= view('admin/security/_nav') ?>

<div class="row g-3 mb-3">
  <?php foreach ([['Attacks (24 h)', $kpi['events24'] ?? 0, 'shield'], ['Blocked (24 h)', $kpi['blocked24'] ?? 0, 'shield'], ['Attacks (7 days)', $kpi['events7'] ?? 0, 'chart'], ['Attacking IPs (7 days)', $kpi['ips7'] ?? 0, 'users'], ['IPs blocked now', $kpi['bans'] ?? 0, 'shield']] as [$label, $n, $ico]): ?>
    <div class="col-6 col-lg"><div class="kpi"><div class="d-flex justify-content-between align-items-start"><span class="kpi-label"><?= e($label) ?></span><span class="kpi-ico"><?= admin_icon($ico) ?></span></div><div class="kpi-value"><?= number_format((int) $n) ?></div></div></div>
  <?php endforeach ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8"><div class="panel h-100">
    <h2 class="h6 mb-3">Attacks per day, last 14 days</h2>
    <?php $max = max(1, ...array_values(array_map('array_sum', $chart ?: [[0]]))); ?>
    <div class="sec-chart" role="img" aria-label="Attacks per day by severity">
      <?php foreach ($chart as $day => $s): ?>
        <div class="bar" style="height:<?= max(2, (int) round(array_sum($s) / $max * 100)) ?>%" title="<?= e(date('d M', strtotime($day)) . ': ' . array_sum($s)) ?>">
          <?php foreach ($s as $sev => $c): if ($c): ?><span class="<?= $sev ?>" style="height:<?= round($c / max(1, array_sum($s)) * 100, 1) ?>%"></span><?php endif; endforeach ?>
        </div>
      <?php endforeach ?>
    </div>
    <div class="d-flex justify-content-between small text-muted mt-1"><span><?= e(date('d M', strtotime((string) array_key_first($chart ?: [date('Y-m-d') => 0])))) ?></span><span>Today</span></div>
    <div class="small mt-2"><?php foreach (SecurityLog::SEVERITIES as $k => $l): ?><span class="me-3"><?= Security::sevBadge($k) ?></span><?php endforeach ?></div>
  </div></div>
  <div class="col-lg-4"><div class="panel h-100">
    <h2 class="h6 mb-3">By type, last 7 days</h2>
    <?php if (! $cats): ?><p class="text-muted small mb-0">No attacks recorded in the last 7 days.</p><?php endif ?>
    <ul class="list-unstyled mb-0 small">
      <?php foreach ($cats as $c): ?><li class="d-flex justify-content-between py-1 border-bottom"><a href="<?= site_url('admin/security/events?category=' . urlencode($c['category'])) ?>"><?= e(SecurityLog::CATEGORIES[$c['category']] ?? $c['category']) ?></a><strong><?= (int) $c['n'] ?></strong></li><?php endforeach ?>
    </ul>
  </div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6"><div class="panel p-0 h-100">
    <h2 class="h6 p-3 mb-0">Top attacking IPs, last 7 days</h2>
    <div class="table-responsive"><table class="table table-admin align-middle mb-0">
      <thead><tr><th>IP</th><th>Events</th><th>Blocked</th><th>Last seen</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($top as $t): ?>
        <tr><td><a class="font-monospace small" href="<?= site_url('admin/security/events?ip=' . urlencode($t['ip'])) ?>"><?= e($t['ip']) ?></a><?php if (isset($bans[$t['ip']])): ?> <span class="badge text-bg-danger">blocked</span><?php endif ?></td>
          <td><?= (int) $t['n'] ?></td><td><?= (int) $t['blocked'] ?></td><td class="small text-nowrap"><?= e(date('d M, H:i', strtotime($t['last_seen']))) ?></td>
          <td class="text-end"><?php if (! isset($bans[$t['ip']]) && $t['ip'] !== $myIp): ?><a class="btn btn-outline-danger btn-sm" href="<?= site_url('admin/security/bans?ip=' . urlencode($t['ip'])) ?>">Block</a><?php endif ?></td></tr>
      <?php endforeach ?>
      <?php if (! $top): ?><tr><td colspan="5" class="text-muted small">Nothing yet.</td></tr><?php endif ?>
      </tbody></table></div>
  </div></div>
  <div class="col-lg-6"><div class="panel p-0 h-100">
    <h2 class="h6 p-3 mb-0">Latest high-risk attacks</h2>
    <div class="table-responsive"><table class="table table-admin align-middle mb-0">
      <thead><tr><th>When</th><th>Type</th><th>IP</th><th>Severity</th></tr></thead>
      <tbody>
      <?php foreach ($latest as $r): ?>
        <tr><td class="small text-nowrap"><a href="<?= site_url('admin/security/events/' . $r['id']) ?>"><?= e(date('d M, H:i', strtotime($r['created_at']))) ?></a></td>
          <td class="small"><?= e(SecurityLog::CATEGORIES[$r['category']] ?? $r['category']) ?></td><td class="font-monospace small"><?= e($r['ip']) ?></td><td><?= Security::sevBadge($r['severity']) ?></td></tr>
      <?php endforeach ?>
      <?php if (! $latest): ?><tr><td colspan="4" class="text-muted small">No high-risk attacks recorded.</td></tr><?php endif ?>
      </tbody></table></div>
  </div></div>
</div>

<div class="panel">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h2 class="h6 mb-0">Security checklist</h2>
    <form method="post" action="<?= site_url('admin/security/purge') ?>" data-confirm="Delete attack log entries older than <?= (int) (setting('log_retention_days') ?: 90) ?> days?"><?= csrf_field() ?><button class="btn btn-outline-secondary btn-sm" type="submit">Delete old log entries</button></form>
  </div>
  <ul class="list-unstyled posture mb-0">
    <?php foreach ($posture as $p): ?>
      <li><span class="dot dot-<?= e($p['status']) ?>" aria-hidden="true"></span>
        <div class="flex-grow-1"><strong class="small"><?= e($p['label']) ?></strong> <span class="visually-hidden">(<?= e($p['status']) ?>)</span><div class="small text-muted"><?= e($p['detail']) ?></div></div>
        <?php if ($p['link']): ?><a class="small text-nowrap" href="<?= site_url($p['link'][1]) ?>"><?= e($p['link'][0]) ?></a><?php endif ?></li>
    <?php endforeach ?>
  </ul>
</div>
