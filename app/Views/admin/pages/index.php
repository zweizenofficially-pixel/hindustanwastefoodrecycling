<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Edit every page of the website: its sections, search engine details and its own fonts and colours. Site-wide fonts and colours are under <a href="<?= site_url('admin/theme') ?>">Theme</a>; header and footer links under <a href="<?= site_url('admin/menus') ?>">Menus &amp; header</a>.</p></div>
</div>
<div class="table-responsive panel p-0">
  <table class="table table-admin table-pages align-middle mb-0">
    <thead><tr><th>Page</th><th>Content</th><th>Status</th><th>Last updated</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($pages as $p): ?>
      <?php
      $path     = $p['slug'] === 'home' ? '/' : '/' . $p['slug'];
      $sections = json_decode((string) ($p['sections_json'] ?? ''), true) ?: [];
      $shown    = count(array_filter($sections, static fn ($s) => ($s['visible'] ?? '1') === '1'));
      $fields   = 0;
      foreach ($sections as $s) {
          $fields += count(array_filter($s, static fn ($v, $k) => ! in_array($k, ['type', 'visible'], true) && $v !== '' && $v !== [], ARRAY_FILTER_USE_BOTH));
      }
      ?>
      <tr>
        <td><a class="fw-semibold text-reset text-decoration-none" href="<?= site_url('admin/pages/' . $p['id'] . '/edit') ?>"><?= e($p['title']) ?></a><div class="small text-muted font-monospace"><?= e($path) ?></div></td>
        <td class="small"><?= $sections ? $fields . ' fields · ' . count($sections) . ' section' . (count($sections) === 1 ? '' : 's') . ($shown < count($sections) ? ' <span class="text-muted">(' . (count($sections) - $shown) . ' hidden)</span>' : '') : '<span class="text-muted">Fixed layout</span>' ?></td>
        <td><span class="status-dot status-dot-<?= $p['status'] === 'published' ? 'on' : 'off' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
        <td class="small text-nowrap"><?= e(date('d M Y, H:i', strtotime($p['updated_at']))) ?></td>
        <td class="text-end text-nowrap">
          <a class="btn btn-sm btn-outline-secondary" href="<?= site_url($p['slug'] === 'home' ? '' : $p['slug']) ?>" target="_blank" rel="noopener">↗ View</a>
          <a class="btn btn-sm btn-primary" href="<?= site_url('admin/pages/' . $p['id'] . '/edit') ?>">Edit</a>
        </td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
