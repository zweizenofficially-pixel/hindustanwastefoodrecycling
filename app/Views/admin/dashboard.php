<?php use App\Libraries\LeadTypes; ?>
<h1 class="mb-4"><?= e($title) ?></h1>
<?php if (! $canLeads): ?>
  <div class="panel"><p class="mb-0">Welcome, <?= e(session('admin_name')) ?>. Use the menu to manage the sections your role has access to.</p></div>
<?php else: ?>
<div class="row g-3 mb-4">
  <?php foreach (['total' => 'Total enquiries', 'new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'converted' => 'Converted', 'last30' => 'Last 30 days'] as $key => $label): ?>
    <div class="col-6 col-md-4 col-xl-2">
      <a class="kpi d-block text-decoration-none" href="<?= site_url('admin/leads' . (in_array($key, ['total', 'last30'], true) ? '' : '?status=' . $key)) ?>">
        <div class="kpi-value"><?= number_format($counts[$key]) ?></div>
        <div class="kpi-label"><?= e($label) ?></div>
      </a>
    </div>
  <?php endforeach ?>
</div>
<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Recent enquiries</h2>
        <a class="small" href="<?= site_url('admin/leads') ?>">All enquiries</a>
      </div>
      <?php if (! $recent): ?>
        <p class="text-muted mb-0">No enquiries yet. They appear here as soon as a website form is submitted.</p>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table table-admin table-hover align-middle">
          <thead><tr><th>Reference</th><th>Name</th><th>Type</th><th>Status</th><th>Received</th></tr></thead>
          <tbody>
          <?php foreach ($recent as $r): ?>
            <tr>
              <td><a href="<?= site_url('admin/leads/' . $r['type'] . '/' . $r['id']) ?>"><?= e($r['reference_no']) ?></a></td>
              <td><?= e($r['display_name']) ?></td>
              <td class="small"><?= e(LeadTypes::LABELS[$r['type']]) ?></td>
              <td><?= view('admin/_status', ['status' => $r['status']]) ?></td>
              <td class="small text-nowrap"><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></td>
            </tr>
          <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php endif ?>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="panel mb-4">
      <h2 class="h5 mb-3">Follow-ups due (next 7 days and overdue)</h2>
      <?php if (! $followups): ?>
        <p class="text-muted mb-0">No pending follow-ups.</p>
      <?php else: ?>
        <ul class="list-unstyled mb-0">
        <?php foreach ($followups as $f): ?>
          <?php $overdue = strtotime($f['due_at']) < time(); ?>
          <li class="border-bottom py-2">
            <a href="<?= site_url('admin/leads/' . $f['enquiry_type'] . '/' . $f['enquiry_id']) ?>"><?= e(LeadTypes::LABELS[$f['enquiry_type']] ?? $f['enquiry_type']) ?> #<?= (int) $f['enquiry_id'] ?></a>
            <span class="small <?= $overdue ? 'overdue' : 'text-muted' ?>"> · <?= $overdue ? 'Overdue: ' : '' ?><?= e(date('d M Y, H:i', strtotime($f['due_at']))) ?></span>
            <?php if ($f['note']): ?><div class="small"><?= e($f['note']) ?></div><?php endif ?>
            <?php if ($f['admin_name']): ?><div class="small text-muted">By <?= e($f['admin_name']) ?></div><?php endif ?>
          </li>
        <?php endforeach ?>
        </ul>
      <?php endif ?>
    </div>
    <div class="panel">
      <h2 class="h5 mb-3">Enquiries by form</h2>
      <ul class="list-unstyled mb-0">
        <?php foreach ($byType as $type => $n): ?>
          <li class="d-flex justify-content-between py-1"><a href="<?= site_url('admin/leads?type=' . $type) ?>"><?= e(LeadTypes::LABELS[$type]) ?></a><strong><?= number_format($n) ?></strong></li>
        <?php endforeach ?>
      </ul>
    </div>
    <div class="panel mt-4">
      <h2 class="h5 mb-3">Contact clicks (last 30 days)</h2>
      <ul class="list-unstyled mb-0">
        <?php foreach (['whatsapp' => 'WhatsApp', 'phone' => 'Phone', 'email' => 'Email'] as $k => $l): ?>
          <li class="d-flex justify-content-between py-1"><span><?= $l ?></span><strong><?= number_format((int) ($clicks[$k] ?? 0)) ?></strong></li>
        <?php endforeach ?>
      </ul>
    </div>
  </div>
</div>
<?php endif ?>
