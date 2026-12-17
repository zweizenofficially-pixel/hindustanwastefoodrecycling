<?php
use App\Libraries\LeadTypes;
use App\Models\EnquiryModel;

$query = static fn (array $extra = []) => http_build_query(array_filter(['type' => $type] + $extra + $filters, static fn ($v) => $v !== ''));
?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Collection, industrial and contact enquiries from the website. Open one to change its status, assign it, add notes and set follow-ups.</p></div>
  <?php if ($canExport): ?><div class="head-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/leads/export?' . $query()) ?>">Export CSV</a></div><?php endif ?>
</div>
<ul class="nav nav-tabs mb-3">
  <?php foreach (LeadTypes::LABELS as $key => $label): ?>
    <li class="nav-item"><a class="nav-link<?= $key === $type ? ' active' : '' ?>" href="<?= site_url('admin/leads?type=' . $key) ?>"<?= $key === $type ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
  <?php endforeach ?>
</ul>
<form class="panel row g-2 align-items-end mb-3" method="get" action="<?= site_url('admin/leads') ?>">
  <input type="hidden" name="type" value="<?= e($type) ?>">
  <div class="col-md-3"><label class="form-label small" for="q">Search</label><input class="form-control form-control-sm" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, mobile, email, reference"></div>
  <div class="col-6 col-md-2"><label class="form-label small" for="status">Status</label>
    <select class="form-select form-select-sm" id="status" name="status"><option value="">Any</option>
      <?php foreach (EnquiryModel::STATUSES as $s): ?><option value="<?= $s ?>"<?= $filters['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?>
    </select></div>
  <div class="col-6 col-md-2"><label class="form-label small" for="assigned">Assigned to</label>
    <select class="form-select form-select-sm" id="assigned" name="assigned"><option value="">Anyone</option>
      <option value="me"<?= $filters['assigned'] === 'me' ? ' selected' : '' ?>>Me</option>
      <option value="none"<?= $filters['assigned'] === 'none' ? ' selected' : '' ?>>Unassigned</option>
      <?php foreach ($team as $id => $name): ?><option value="<?= $id ?>"<?= $filters['assigned'] === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
    </select></div>
  <div class="col-6 col-md-2"><label class="form-label small" for="from">From</label><input class="form-control form-control-sm" type="date" id="from" name="from" value="<?= e($filters['from']) ?>"></div>
  <div class="col-6 col-md-2"><label class="form-label small" for="to">To</label><input class="form-control form-control-sm" type="date" id="to" name="to" value="<?= e($filters['to']) ?>"></div>
  <div class="col-md-1 d-flex gap-1"><button class="btn btn-primary btn-sm w-100" type="submit">Filter</button></div>
</form>
<?php if (! $rows): ?>
  <div class="panel text-muted">No enquiries match these filters.</div>
<?php else: ?>
<div class="table-responsive panel p-0">
  <table class="table table-admin table-hover align-middle">
    <thead><tr><th>Reference</th><th>Name</th><th>Mobile</th><th><?= $type === 'contact' ? 'Subject' : ($type === 'industrial' ? 'Company' : 'Organisation') ?></th><th>Status</th><th>Assigned</th><th>Received</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="text-nowrap"><a href="<?= site_url('admin/leads/' . $type . '/' . $r['id']) ?>"><?= e($r['reference_no']) ?></a></td>
        <td><?= e($r[LeadTypes::NAME[$type]]) ?></td>
        <td class="text-nowrap"><?= e($r['mobile']) ?></td>
        <td><?= e($r[LeadTypes::ORG[$type]] ?? '') ?></td>
        <td><?= view('admin/_status', ['status' => $r['status']]) ?></td>
        <td class="small"><?= e($team[$r['assigned_to']] ?? '—') ?></td>
        <td class="small text-nowrap"><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<div class="mt-3"><?= $pager->links('default', 'bootstrap') ?></div>
<?php endif ?>
