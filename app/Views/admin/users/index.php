<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="mb-0"><?= e($title) ?></h1>
  <a class="btn btn-primary btn-sm" href="<?= site_url('admin/users/new') ?>">Add user</a>
</div>
<div class="table-responsive panel p-0">
  <table class="table table-admin table-hover align-middle">
    <thead><tr><th>Name</th><th>Email</th><th>Roles</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><?= e($u['name']) ?><?= (int) $u['id'] === (int) session('admin_id') ? ' <span class="small text-muted">(you)</span>' : '' ?></td>
        <td class="small"><?= e($u['email']) ?></td>
        <td class="small"><?= e(implode(', ', $roles[$u['id']] ?? ['No role'])) ?></td>
        <td><span class="badge badge-status <?= $u['status'] === 'active' ? 'status-converted' : 'status-lost' ?>"><?= e(ucfirst($u['status'])) ?></span><?php if ($u['locked_until'] && strtotime($u['locked_until']) > time()): ?> <span class="small overdue">locked</span><?php endif ?></td>
        <td class="small text-nowrap"><?= $u['last_login_at'] ? e(date('d M Y, H:i', strtotime($u['last_login_at']))) : 'Never' ?></td>
        <td><a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>">Edit</a></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
