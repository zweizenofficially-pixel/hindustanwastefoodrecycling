<?php
use App\Services\ChatService;

$base    = site_url('admin/chats/' . $conv['id']);
$present = array_map(static fn ($m) => ChatService::present($m, false), $messages);
$lastId  = $present ? end($present)['id'] : 0;
?>
<p class="mb-2"><a href="<?= site_url('admin/chats') ?>">← Live chat</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <h1 class="mb-0"><?= e($conv['visitor_name']) ?> <span class="badge badge-status status-<?= $conv['status'] === 'open' ? 'new' : 'lost' ?>" data-chat-status><?= e(ucfirst($conv['status'])) ?></span></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-sm btn-outline-secondary" href="tel:+91<?= e($conv['visitor_mobile']) ?>">Call</a>
    <a class="btn btn-sm btn-outline-success" href="https://wa.me/91<?= e($conv['visitor_mobile']) ?>" target="_blank" rel="noopener">WhatsApp</a>
  </div>
</div>
<div class="row g-4">
  <div class="col-xl-8">
    <div class="panel chat-panel" data-admin-chat="<?= $base ?>" data-last-id="<?= (int) $lastId ?>">
      <div class="chat-log" data-chat-log aria-live="polite">
        <?php foreach ($present as $m): ?>
          <div class="chat-msg chat-msg-<?= $m['sender'] === 'admin' ? 'out' : 'in' ?>" data-id="<?= $m['id'] ?>">
            <div class="chat-bubble"><?= e($m['body']) ?></div>
            <div class="chat-meta"><?= e($m['sender'] === 'admin' ? $m['name'] : $conv['visitor_name']) ?> · <?= e($m['time']) ?></div>
          </div>
        <?php endforeach ?>
      </div>
      <form class="chat-reply" method="post" action="<?= $base ?>/reply" data-chat-reply><?= csrf_field() ?>
        <label class="visually-hidden" for="body">Reply</label>
        <textarea class="form-control" id="body" name="body" rows="2" maxlength="<?= ChatService::MAX_BODY ?>" required placeholder="Type a reply… (Enter to send, Shift+Enter for a new line)"></textarea>
        <button class="btn btn-primary" type="submit">Send</button>
      </form>
      <div class="small text-danger mt-2 d-none" data-chat-error role="alert"></div>
    </div>
  </div>
  <div class="col-xl-4">
    <form class="panel mb-4" method="post" action="<?= $base ?>/update"><?= csrf_field() ?>
      <h2 class="h5 mb-3">Status and owner</h2>
      <label class="form-label" for="status">Status</label>
      <select class="form-select mb-3" id="status" name="status">
        <?php foreach (['open' => 'Open', 'closed' => 'Closed'] as $s => $label): ?><option value="<?= $s ?>"<?= $conv['status'] === $s ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?>
      </select>
      <label class="form-label" for="assigned_to">Assigned to</label>
      <select class="form-select mb-3" id="assigned_to" name="assigned_to"><option value="">Unassigned</option>
        <?php foreach ($team as $id => $name): ?><option value="<?= $id ?>"<?= (int) $conv['assigned_to'] === $id ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
      </select>
      <button class="btn btn-primary" type="submit">Save</button>
    </form>
    <div class="panel mb-4">
      <h2 class="h5 mb-3">Enquiry</h2>
      <?php if ($conv['lead_id']): ?>
        <p class="mb-0">This chat is saved as an enquiry. <a href="<?= site_url('admin/leads/' . e($conv['lead_type']) . '/' . (int) $conv['lead_id']) ?>">Open the enquiry</a></p>
      <?php elseif (\App\Libraries\Access::can('leads.update')): ?>
        <p class="small text-muted">Saves the visitor's name, mobile and this transcript as a General contact enquiry, so it can be tracked with notes and follow-ups.</p>
        <form method="post" action="<?= $base ?>/lead"><?= csrf_field() ?><button class="btn btn-outline-forest btn-sm" type="submit">Save as enquiry</button></form>
      <?php else: ?>
        <p class="small text-muted mb-0">Not saved as an enquiry.</p>
      <?php endif ?>
    </div>
    <div class="panel">
      <h2 class="h5 mb-3">Visitor</h2>
      <dl class="row dl-admin mb-0">
        <dt class="col-5">Mobile</dt><dd class="col-7"><?= e($conv['visitor_mobile']) ?></dd>
        <dt class="col-5">Started</dt><dd class="col-7"><?= e(date('d M Y, H:i', strtotime($conv['created_at']))) ?></dd>
        <dt class="col-5">Page</dt><dd class="col-7 text-break"><?= e($conv['source_page'] ?? '') ?: '—' ?></dd>
      </dl>
    </div>
  </div>
</div>
