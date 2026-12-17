<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Who did what and when: sign-ins, enquiry changes, content, settings and users.</p></div>
</div>
<form class="panel row g-2 align-items-end mb-3" method="get">
  <div class="col-md-4"><label class="form-label small" for="action">Action</label>
    <select class="form-select form-select-sm" id="action" name="action"><option value="">All actions</option>
      <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>"<?= $action === $a ? ' selected' : '' ?>><?= e($a) ?></option><?php endforeach ?>
    </select></div>
  <div class="col-md-4"><label class="form-label small" for="admin">User</label>
    <select class="form-select form-select-sm" id="admin" name="admin"><option value="">Everyone</option>
      <?php foreach ($team as $id => $name): ?><option value="<?= $id ?>"<?= $admin === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
    </select></div>
  <div class="col-md-2"><button class="btn btn-primary btn-sm w-100" type="submit">Filter</button></div>
</form>
<div class="table-responsive panel p-0">
  <table class="table table-admin align-middle">
    <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="small text-nowrap"><?= e(date('d M Y, H:i:s', strtotime($r['created_at']))) ?></td>
        <td class="small"><?= e($r['admin_name'] ?? '—') ?></td>
        <td class="small"><code><?= e($r['action']) ?></code></td>
        <td class="small"><?= e($r['description'] ?? '') ?></td>
        <td class="small text-muted"><?= e($r['ip_address'] ?? '') ?></td>
      </tr>
    <?php endforeach ?>
    <?php if (! $rows): ?><tr><td colspan="5" class="text-muted">No activity recorded.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
<div class="mt-3"><?= $pager->links('default', 'bootstrap') ?></div>
