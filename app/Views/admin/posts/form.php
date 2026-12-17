<?php
$v      = static fn (string $f) => old($f, $post[$f] ?? '');
$action = $post['id'] ? site_url('admin/posts/' . $post['id']) : site_url('admin/posts');
$date   = $v('published_at') ? date('Y-m-d\TH:i', strtotime($v('published_at'))) : '';
?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Write the article, choose its category and image, and set its search engine title and description.</p></div>
  <div class="head-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/posts') ?>">← Blog posts</a></div>
</div>
<form method="post" action="<?= $action ?>"><?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-xl-8">
      <div class="panel">
        <div class="mb-3"><label class="form-label" for="title">Title</label><input class="form-control form-control-lg" id="title" name="title" value="<?= e($v('title')) ?>" maxlength="190" required></div>
        <div class="mb-3"><label class="form-label" for="slug">URL slug</label>
          <div class="input-group"><span class="input-group-text small">/knowledge-centre/</span><input class="form-control" id="slug" name="slug" value="<?= e($v('slug')) ?>" maxlength="190" data-slug-from="title"></div></div>
        <div class="mb-3"><label class="form-label" for="excerpt">Excerpt</label><textarea class="form-control" id="excerpt" name="excerpt" rows="2" maxlength="500"><?= e($v('excerpt')) ?></textarea><div class="form-text">Shown on the Knowledge Centre list. Up to 500 characters.</div></div>
        <div><label class="form-label" for="content">Content (HTML)</label><textarea class="form-control font-monospace" id="content" name="content" rows="18"><?= e($v('content')) ?></textarea>
          <div class="form-text">Allowed: &lt;p&gt;, &lt;h2&gt;–&lt;h4&gt;, &lt;strong&gt;, &lt;em&gt;, &lt;ul&gt;/&lt;ol&gt;/&lt;li&gt;, &lt;a href&gt;, &lt;img src alt&gt;, &lt;blockquote&gt;, tables. Anything else is removed when you save. Do not use &lt;h1&gt;; the title is the page heading.</div></div>
      </div>
    </div>
    <div class="col-xl-4">
      <div class="panel mb-4">
        <label class="form-label" for="status">Status</label>
        <?php if ($canPublish): ?>
          <select class="form-select mb-3" id="status" name="status">
            <?php foreach (['draft' => 'Draft', 'published' => 'Published', 'unpublished' => 'Unpublished'] as $k => $l): ?><option value="<?= $k ?>"<?= $v('status') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?>
          </select>
        <?php else: ?>
          <p class="mb-3"><?= view('admin/_status', ['status' => $post['status']]) ?> <span class="small text-muted">Your role cannot publish. An editor with publishing rights will publish it.</span></p>
        <?php endif ?>
        <label class="form-label" for="published_at">Publish date</label>
        <input class="form-control mb-1" type="datetime-local" id="published_at" name="published_at" value="<?= e($date) ?>">
        <div class="form-text mb-3">Leave empty to use the moment you publish. A future date schedules the post.</div>
        <button class="btn btn-primary w-100" type="submit">Save post</button>
      </div>
      <div class="panel mb-4">
        <label class="form-label" for="category_id">Category</label>
        <select class="form-select mb-3" id="category_id" name="category_id"><option value="">Uncategorised</option>
          <?php foreach ($categories as $id => $name): ?><option value="<?= $id ?>"<?= (int) $v('category_id') === $id ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
        </select>
        <?= view('admin/_image_select', ['name' => 'featured_image_id', 'label' => 'Featured image', 'images' => $images, 'value' => $v('featured_image_id')]) ?>
      </div>
      <div class="panel">
        <div class="mb-3"><label class="form-label" for="meta_title">SEO title</label><input class="form-control" id="meta_title" name="meta_title" value="<?= e($v('meta_title')) ?>" maxlength="190"></div>
        <div><label class="form-label" for="meta_description">Meta description</label><textarea class="form-control" id="meta_description" name="meta_description" rows="3" maxlength="320"><?= e($v('meta_description')) ?></textarea></div>
      </div>
    </div>
  </div>
</form>
<?php if ($post['id'] && ($canPublish || $post['status'] !== 'published')): ?>
  <form class="mt-3" method="post" action="<?= site_url('admin/posts/' . $post['id'] . '/delete') ?>" data-confirm="Delete this post?"><?= csrf_field() ?><button class="btn btn-link text-danger p-0" type="submit">Delete post</button></form>
<?php endif ?>
