<h1 class="mb-3"><?= e($title) ?></h1>
<p class="text-muted">Open a page to edit its sections (add, reorder, hide or delete any block of text, images, cards, FAQs, galleries and calls to action), its search engine title and description, and its own fonts and colours. Site-wide fonts and colours are under <a href="<?= site_url('admin/theme') ?>">Theme</a>; header and footer links under <a href="<?= site_url('admin/menus') ?>">Menus &amp; header</a>.</p>
<div class="table-responsive panel p-0">
  <table class="table table-admin table-hover align-middle">
    <thead><tr><th>Page</th><th>URL</th><th>SEO title</th><th>Status</th><th>Updated</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pages as $p): ?>
      <?php $url = $p['slug'] === 'home' ? '/' : '/' . $p['slug']; ?>
      <tr>
        <td><?= e($p['title']) ?></td>
        <td class="small"><a href="<?= site_url($p['slug'] === 'home' ? '' : $p['slug']) ?>" target="_blank" rel="noopener"><?= e($url) ?></a></td>
        <td class="small"><?= e($p['meta_title'] ?: '—') ?></td>
        <td><?= view('admin/_status', ['status' => $p['status']]) ?></td>
        <td class="small text-nowrap"><?= e(date('d M Y', strtotime($p['updated_at']))) ?></td>
        <td><a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/pages/' . $p['id'] . '/edit') ?>">Edit</a></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
