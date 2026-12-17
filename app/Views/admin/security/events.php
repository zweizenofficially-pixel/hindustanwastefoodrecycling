<?php use App\Controllers\Admin\Security; use App\Libraries\SecurityLog; $q = http_build_query(array_filter($filters)); ?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0"><?= number_format($total) ?> event<?= $total === 1 ? '' : 's' ?>. Payloads are shown as plain text and never run.</p></div>
  <div class="head-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/security/events/export' . ($q ? '?' . $q : '')) ?>">Export CSV</a></div>
</div>
<?= view('admin/security/_nav') ?>
<form class="panel row g-2 align-items-end mb-3" method="get">
  <div class="col-md-2"><label class="form-label small" for="f-ip">IP</label><input class="form-control form-control-sm" id="f-ip" name="ip" value="<?= e($filters['ip']) ?>"></div>
  <?php foreach (['category' => ['Type', SecurityLog::CATEGORIES], 'severity' => ['Severity', SecurityLog::SEVERITIES], 'action' => ['Action', SecurityLog::ACTIONS]] as $k => [$label, $opts]): ?>
    <div class="col-md-2"><label class="form-label small" for="f-<?= $k ?>"><?= $label ?></label>
      <select class="form-select form-select-sm" id="f-<?= $k ?>" name="<?= $k ?>"><option value="">All</option>
        <?php foreach ($opts as $v => $l): ?><option value="<?= e($v) ?>"<?= $filters[$k] === $v ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></div>
  <?php endforeach ?>
  <div class="col-6 col-md-1"><label class="form-label small" for="f-from">From</label><input class="form-control form-control-sm" type="date" id="f-from" name="from" value="<?= e($filters['from']) ?>"></div>
  <div class="col-6 col-md-1"><label class="form-label small" for="f-to">To</label><input class="form-control form-control-sm" type="date" id="f-to" name="to" value="<?= e($filters['to']) ?>"></div>
  <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary btn-sm flex-fill" type="submit">Filter</button><a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/security/events') ?>">Reset</a></div>
</form>
<div class="table-responsive panel p-0">
  <table class="table table-admin align-middle mb-0">
    <thead><tr><th>When</th><th>IP</th><th>Type</th><th>Request</th><th>Severity</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="small text-nowrap"><a href="<?= site_url('admin/security/events/' . $r['id']) ?>"><?= e(date('d M Y, H:i:s', strtotime($r['created_at']))) ?></a></td>
        <td class="font-monospace small"><a href="<?= site_url('admin/security/events?ip=' . urlencode($r['ip'])) ?>"><?= e($r['ip']) ?></a><?php if (isset($bans[$r['ip']])): ?> <span class="badge text-bg-danger">blocked</span><?php endif ?></td>
        <td class="small"><?= e(SecurityLog::CATEGORIES[$r['category']] ?? $r['category']) ?><div class="text-muted"><?= e($r['rule']) ?></div></td>
        <td class="small text-break" style="max-width:22rem"><?= e(trim(($r['method'] ?? '') . ' ' . mb_strimwidth((string) $r['uri'], 0, 80, '...'))) ?></td>
        <td><?= Security::sevBadge($r['severity']) ?></td>
        <td><?= Security::actionLabel($r['action']) ?></td>
      </tr>
    <?php endforeach ?>
    <?php if (! $rows): ?><tr><td colspan="6" class="text-muted">No events match.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
<div class="mt-3"><?= $pager->links('default', 'bootstrap') ?></div>
