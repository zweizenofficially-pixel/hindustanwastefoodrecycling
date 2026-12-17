<?php use App\Libraries\LeadTypes; ?>
<?php
$hour  = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$first = strtok((string) session('admin_name'), ' ') ?: 'there';
?>
<div class="dash-hello mb-4">
  <div class="dash-date"><?= e(date('l, j F Y')) ?></div>
  <h1 class="dash-greet"><?= e($greet) ?>, <span><?= e($first) ?></span></h1>
</div>
<?php foreach ($warnings as [$text, $btn, $url]): ?>
  <div class="dash-warn mb-3">
    <span class="dash-warn-ico" aria-hidden="true">!</span>
    <span class="flex-grow-1"><?= e($text) ?></span>
    <a class="btn btn-sm btn-outline-dark text-nowrap" href="<?= site_url($url) ?>"><?= e($btn) ?> &rarr;</a>
  </div>
<?php endforeach ?>
<?php if (! $canLeads): ?>
  <div class="panel mb-4"><p class="mb-0">Use the menu or the shortcuts below to manage the sections your role has access to.</p></div>
<?php else: ?>
<div class="row g-3 mb-4 mt-1">
  <?php foreach ([
      'total'     => ['All enquiries', 'mail', ''],
      'new'       => ['New', 'bell', '?status=new'],
      'contacted' => ['Contacted', 'chat', '?status=contacted'],
      'qualified' => ['Qualified', 'shield', '?status=qualified'],
      'converted' => ['Converted', 'chart', '?status=converted'],
      'last30'    => ['Last 30 days', 'history', ''],
  ] as $key => [$label, $icon, $q]): ?>
    <div class="col-6 col-md-4 col-xxl-2">
      <a class="kpi d-block text-decoration-none" href="<?= site_url('admin/leads' . $q) ?>">
        <div class="d-flex justify-content-between align-items-start"><span class="kpi-label"><?= e($label) ?></span><span class="kpi-ico"><?= admin_icon($icon) ?></span></div>
        <div class="kpi-value"><?= number_format($counts[$key]) ?></div>
        <?php if ($key === 'total'): ?><div class="kpi-sub"><b><?= (int) $counts['today'] ?></b> today · <b><?= (int) $counts['week'] ?></b> last 7 days</div><?php endif ?>
      </a>
    </div>
  <?php endforeach ?>
</div>
<?php endif ?>
<?php if ($actions): ?>
<div class="panel mb-4">
  <h2 class="h5 mb-3">Quick actions</h2>
  <div class="row g-2">
    <?php foreach ($actions as [$url, $label, , $icon]): ?>
      <div class="col-6 col-md-4 col-xl-3"><a class="quick-action" href="<?= site_url($url) ?>"><?= admin_icon($icon) ?><span><?= e($label) ?></span></a></div>
    <?php endforeach ?>
  </div>
  <div class="dash-totals mt-3 pt-3">
    <?php foreach ($totals as $label => $n): ?><div><strong><?= number_format($n) ?></strong><span><?= e($label) ?></span></div><?php endforeach ?>
  </div>
</div>
<?php endif ?>
<?php if ($canLeads): ?>
<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Recent enquiries</h2>
        <a class="small" href="<?= site_url('admin/leads') ?>">All enquiries &rarr;</a>
      </div>
      <?php if (! $recent): ?>
        <p class="text-muted mb-0">No enquiries yet. They appear here as soon as a website form is submitted.</p>
      <?php else: ?>
      <ul class="lead-list list-unstyled mb-0">
        <?php foreach ($recent as $r): ?>
          <li>
            <a href="<?= site_url('admin/leads/' . $r['type'] . '/' . $r['id']) ?>">
              <span class="lead-ico"><?= admin_icon($r['type'] === 'industrial' ? 'chart' : ($r['type'] === 'contact' ? 'chat' : 'mail')) ?></span>
              <span class="flex-grow-1 min-w-0">
                <span class="lead-name"><?= e($r['display_name']) ?></span> <span class="small text-muted"><?= e(LeadTypes::LABELS[$r['type']]) ?></span>
                <span class="d-block small text-muted text-truncate"><?= e($r['reference_no']) ?><?= $r['mobile'] ? ' · ' . e($r['mobile']) : '' ?></span>
              </span>
              <?= view('admin/_status', ['status' => $r['status']]) ?>
              <span class="small text-muted text-nowrap d-none d-sm-inline"><?= e(date('j M, H:i', strtotime($r['created_at']))) ?></span>
            </a>
          </li>
        <?php endforeach ?>
      </ul>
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
