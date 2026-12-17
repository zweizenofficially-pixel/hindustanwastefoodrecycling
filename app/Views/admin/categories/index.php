<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Group Knowledge Centre posts by topic. Deleting a category keeps its posts.</p></div>
</div>
<div class="row g-4">
  <div class="col-xl-7">
    <?php if (! $categories): ?><div class="panel text-muted">No categories yet.</div><?php endif ?>
    <?php foreach ($categories as $c): ?>
      <details class="panel mb-2">
        <summary class="d-flex justify-content-between"><span><strong><?= e($c['name']) ?></strong> <span class="small text-muted">/<?= e($c['slug']) ?></span></span><span class="small text-muted"><?= (int) $c['posts'] ?> posts</span></summary>
        <form class="mt-3" method="post" action="<?= site_url('admin/categories/' . $c['id']) ?>"><?= csrf_field() ?>
          <?= view('admin/categories/_fields', ['c' => $c, 'prefix' => 'c' . $c['id']]) ?>
          <button class="btn btn-primary btn-sm mt-3" type="submit">Save</button>
        </form>
        <form class="mt-2" method="post" action="<?= site_url('admin/categories/' . $c['id'] . '/delete') ?>" data-confirm="Delete category &quot;<?= e($c['name']) ?>&quot;? Its posts become uncategorised."><?= csrf_field() ?>
          <button class="btn btn-link btn-sm text-danger p-0" type="submit">Delete category</button>
        </form>
      </details>
    <?php endforeach ?>
  </div>
  <div class="col-xl-5">
    <form class="panel" method="post" action="<?= site_url('admin/categories') ?>"><?= csrf_field() ?>
      <h2 class="h5 mb-3">Add category</h2>
      <?= view('admin/categories/_fields', ['c' => ['name' => old('name'), 'slug' => old('slug'), 'description' => old('description'), 'meta_title' => old('meta_title'), 'meta_description' => old('meta_description'), 'sort_order' => old('sort_order', 0)], 'prefix' => 'new']) ?>
      <button class="btn btn-primary mt-3" type="submit">Add category</button>
    </form>
  </div>
</div>
