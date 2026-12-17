<div class="admin-page-head">
  <div><h1 class="mb-0"><?= e($title) ?></h1><p class="text-muted mb-0">Conversations from the chat window on the website. Reply here; the visitor sees it straight away.</p></div>
  <span class="small text-muted" data-chat-inbox-refresh>Updates automatically</span>
</div>
<ul class="nav nav-tabs mb-3">
  <?php foreach (['open' => 'Open', 'closed' => 'Closed', 'all' => 'All'] as $key => $label): ?>
    <li class="nav-item"><a class="nav-link<?= $key === $status ? ' active' : '' ?>" href="<?= site_url('admin/chats?status=' . $key) ?>"<?= $key === $status ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
  <?php endforeach ?>
</ul>
<form class="panel row g-2 align-items-end mb-3" method="get" action="<?= site_url('admin/chats') ?>">
  <input type="hidden" name="status" value="<?= e($status) ?>">
  <div class="col-md-5"><label class="form-label small" for="q">Search</label><input class="form-control form-control-sm" id="q" name="q" value="<?= e($q) ?>" placeholder="Visitor name or mobile"></div>
  <div class="col-md-2"><button class="btn btn-primary btn-sm w-100" type="submit">Search</button></div>
</form>
<?php if (! $rows): ?>
  <div class="panel text-muted">No conversations here yet. New website chats appear in this list.</div>
<?php else: ?>
<div class="table-responsive panel p-0">
  <table class="table table-admin table-hover align-middle">
    <thead><tr><th>Visitor</th><th>Mobile</th><th>Unread</th><th>Status</th><th>Assigned</th><th>Enquiry</th><th>Last message</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['unread_admin'] > 0 ? 'fw-semibold' : '' ?>">
        <td><a href="<?= site_url('admin/chats/' . $r['id']) ?>"><?= e($r['visitor_name']) ?></a></td>
        <td class="text-nowrap"><?= e($r['visitor_mobile']) ?></td>
        <td><?php if ($r['unread_admin'] > 0): ?><span class="badge text-bg-danger"><?= (int) $r['unread_admin'] ?> new</span><?php else: ?>—<?php endif ?></td>
        <td><span class="badge badge-status status-<?= $r['status'] === 'open' ? 'new' : 'lost' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td class="small"><?= e($r['assigned_name'] ?? '—') ?></td>
        <td class="small"><?= $r['lead_id'] ? '<a href="' . site_url('admin/leads/' . e($r['lead_type']) . '/' . (int) $r['lead_id']) . '">View enquiry</a>' : '—' ?></td>
        <td class="small text-nowrap"><?= $r['last_message_at'] ? e(date('d M Y, H:i', strtotime($r['last_message_at']))) : '—' ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<div class="mt-3"><?= $pager->links('default', 'bootstrap') ?></div>
<?php endif ?>
