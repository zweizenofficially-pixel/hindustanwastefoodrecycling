<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Articles for the Knowledge Centre. Drafts stay hidden until you publish them.</p></div>
  <div class="head-actions"><a class="btn btn-primary btn-sm" href="<?= site_url('admin/posts/new') ?>">New post</a></div>
</div>
<ul class="nav nav-pills mb-3 small">
  <?php foreach (['' => 'All', 'published' => 'Published', 'draft' => 'Drafts', 'unpublished' => 'Unpublished'] as $k => $l): ?>
    <li class="nav-item"><a class="nav-link<?= $status === $k ? ' active' : '' ?>" href="<?= site_url('admin/posts' . ($k ? '?status=' . $k : '')) ?>"><?= $l ?></a></li>
  <?php endforeach ?>
</ul>
<?php if (! $posts): ?>
  <div class="panel text-muted">No posts yet. <a href="<?= site_url('admin/posts/new') ?>">Write the first one.</a></div>
<?php else: ?>
<div class="table-responsive panel p-0">
  <table class="table table-admin table-hover align-middle">
    <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Publish date</th><th>Author</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($posts as $p): ?>
      <tr>
        <td><a href="<?= site_url('admin/posts/' . $p['id'] . '/edit') ?>"><?= e($p['title']) ?></a></td>
        <td class="small"><?= e($p['category'] ?? '—') ?></td>
        <td><?= view('admin/_status', ['status' => $p['status']]) ?><?php if ($p['status'] === 'published' && strtotime((string) $p['published_at']) > time()): ?> <span class="small text-muted">scheduled</span><?php endif ?></td>
        <td class="small text-nowrap"><?= $p['published_at'] ? e(date('d M Y, H:i', strtotime($p['published_at']))) : '—' ?></td>
        <td class="small"><?= e($p['author'] ?? '—') ?></td>
        <td class="text-nowrap"><?php if ($p['status'] === 'published'): ?><a class="small" href="<?= site_url('knowledge-centre/' . $p['slug']) ?>" target="_blank" rel="noopener">View</a><?php endif ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<div class="mt-3"><?= $pager->links('default', 'bootstrap') ?></div>
<?php endif ?>
