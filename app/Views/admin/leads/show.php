<?php
use App\Libraries\LeadTypes;
use App\Models\EnquiryModel;

$base = site_url('admin/leads/' . $type . '/' . $lead['id']);
$wa   = $lead['whatsapp'] ?? $lead['mobile'];
?>
<p class="mb-2"><a href="<?= site_url('admin/leads?type=' . $type) ?>">← <?= e(LeadTypes::LABELS[$type]) ?> enquiries</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <h1 class="mb-0"><?= e($lead['reference_no']) ?> <?= view('admin/_status', ['status' => $lead['status']]) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-sm btn-outline-secondary" href="tel:+91<?= e($lead['mobile']) ?>">Call</a>
    <a class="btn btn-sm btn-outline-success" href="https://wa.me/91<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a>
    <?php if (! empty($lead['email'])): ?><a class="btn btn-sm btn-outline-secondary" href="mailto:<?= e($lead['email']) ?>">Email</a><?php endif ?>
  </div>
</div>
<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel mb-4">
      <h2 class="h5 mb-3">Details</h2>
      <dl class="row dl-admin mb-0">
        <?php foreach (LeadTypes::FIELDS[$type] as $field => $label): ?>
          <dt class="col-sm-4"><?= e($label) ?></dt><dd class="col-sm-8"><?= e($lead[$field] ?? '') ?: '<span class="text-muted">—</span>' ?></dd>
        <?php endforeach ?>
        <dt class="col-sm-4">Received</dt><dd class="col-sm-8"><?= e(date('d M Y, H:i', strtotime($lead['created_at']))) ?></dd>
        <dt class="col-sm-4">Source page</dt><dd class="col-sm-8"><?= e($lead['source_page'] ?? '') ?: '—' ?></dd>
        <?php if ($lead['utm_source'] || $lead['utm_campaign']): ?><dt class="col-sm-4">Campaign</dt><dd class="col-sm-8"><?= e(implode(' / ', array_filter([$lead['utm_source'], $lead['utm_medium'], $lead['utm_campaign']]))) ?></dd><?php endif ?>
        <dt class="col-sm-4">Email notification</dt><dd class="col-sm-8"><?= e($lead['email_status']) ?><?= $lead['email_error'] ? ' (' . e($lead['email_error']) . ')' : '' ?></dd>
      </dl>
    </div>
    <div class="panel mb-4">
      <h2 class="h5 mb-3">Internal notes</h2>
      <?php if ($canUpdate): ?>
        <form method="post" action="<?= $base ?>/notes" class="mb-3"><?= csrf_field() ?>
          <label class="visually-hidden" for="note">New note</label>
          <textarea class="form-control mb-2" id="note" name="note" rows="3" maxlength="5000" required placeholder="Call summary, site visit outcome, pricing discussed…"></textarea>
          <button class="btn btn-primary btn-sm" type="submit">Add note</button>
        </form>
      <?php endif ?>
      <?php foreach ($notes as $n): ?>
        <div class="border-top pt-2 mt-2"><div class="small text-muted"><?= e($n['admin_name'] ?? 'Removed user') ?> · <?= e(date('d M Y, H:i', strtotime($n['created_at']))) ?></div><div style="white-space: pre-line"><?= e($n['note']) ?></div></div>
      <?php endforeach ?>
      <?php if (! $notes): ?><p class="text-muted small mb-0">No notes yet.</p><?php endif ?>
    </div>
  </div>
  <div class="col-xl-5">
    <?php if ($canUpdate): ?>
    <form class="panel mb-4" method="post" action="<?= $base ?>/update"><?= csrf_field() ?>
      <h2 class="h5 mb-3">Status and owner</h2>
      <label class="form-label" for="status">Status</label>
      <select class="form-select mb-3" id="status" name="status">
        <?php foreach (EnquiryModel::STATUSES as $s): ?><option value="<?= $s ?>"<?= $lead['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?>
      </select>
      <label class="form-label" for="assigned_to">Assigned to</label>
      <select class="form-select mb-3" id="assigned_to" name="assigned_to"><option value="">Unassigned</option>
        <?php foreach ($team as $id => $name): ?><option value="<?= $id ?>"<?= (int) $lead['assigned_to'] === $id ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
      </select>
      <button class="btn btn-primary" type="submit">Save</button>
    </form>
    <?php endif ?>
    <div class="panel mb-4">
      <h2 class="h5 mb-3">Follow-ups</h2>
      <?php foreach ($followups as $f): ?>
        <?php $overdue = $f['status'] === 'pending' && strtotime($f['due_at']) < time(); ?>
        <div class="border-bottom py-2 d-flex justify-content-between gap-2">
          <div>
            <div class="<?= $overdue ? 'overdue' : '' ?>"><?= e(date('d M Y, H:i', strtotime($f['due_at']))) ?> · <span class="small"><?= e($f['status']) ?></span></div>
            <?php if ($f['note']): ?><div class="small"><?= e($f['note']) ?></div><?php endif ?>
          </div>
          <?php if ($canUpdate && $f['status'] === 'pending'): ?>
            <form method="post" action="<?= site_url('admin/followups/' . $f['id']) ?>" class="m-0 d-flex gap-1"><?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-success" name="status" value="done" type="submit">Done</button>
              <button class="btn btn-sm btn-outline-secondary" name="status" value="cancelled" type="submit">Cancel</button>
            </form>
          <?php endif ?>
        </div>
      <?php endforeach ?>
      <?php if (! $followups): ?><p class="text-muted small">No follow-ups scheduled.</p><?php endif ?>
      <?php if ($canUpdate): ?>
        <form method="post" action="<?= $base ?>/followups" class="mt-3"><?= csrf_field() ?>
          <div class="row g-2">
            <div class="col-sm-6"><label class="form-label small" for="due_at">Due</label><input class="form-control form-control-sm" type="datetime-local" id="due_at" name="due_at" required></div>
            <div class="col-sm-6"><label class="form-label small" for="fnote">Reminder</label><input class="form-control form-control-sm" id="fnote" name="note" maxlength="500" placeholder="Call back about pricing"></div>
          </div>
          <button class="btn btn-sm btn-primary mt-2" type="submit">Schedule follow-up</button>
        </form>
      <?php endif ?>
    </div>
    <div class="panel mb-4">
      <h2 class="h5 mb-3">History</h2>
      <?php foreach ($history as $h): ?>
        <div class="small border-bottom py-1"><?= e($h['description']) ?> <span class="text-muted">· <?= e($h['admin_name'] ?? 'System') ?>, <?= e(date('d M Y, H:i', strtotime($h['created_at']))) ?></span></div>
      <?php endforeach ?>
      <?php if (! $history): ?><p class="text-muted small mb-0">No changes yet.</p><?php endif ?>
    </div>
    <?php if ($canDelete): ?>
      <form method="post" action="<?= $base ?>/delete" data-confirm="Delete enquiry <?= e($lead['reference_no']) ?>? It will be hidden from all lists."><?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-danger" type="submit">Delete enquiry</button>
      </form>
    <?php endif ?>
  </div>
</div>
