<?php $v = static fn (string $f) => old($f, $page[$f] ?? ''); ?>
<p class="mb-2"><a href="<?= site_url('admin/pages') ?>">← Pages</a></p>
<h1 class="mb-4"><?= e($title) ?></h1>
<form class="panel" method="post" action="<?= site_url('admin/pages/' . $page['id']) ?>"><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="title">Page name</label><input class="form-control" id="title" name="title" value="<?= e($v('title')) ?>" maxlength="190" required></div>
    <div class="col-md-6"><label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status"<?= $page['slug'] === 'home' ? ' disabled' : '' ?>>
        <?php foreach (['published' => 'Published', 'draft' => 'Draft (hidden, returns 404)'] as $k => $l): ?><option value="<?= $k ?>"<?= $v('status') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?>
      </select>
      <?php if ($page['slug'] === 'home'): ?><input type="hidden" name="status" value="published"><div class="form-text">The home page is always published.</div><?php endif ?>
    </div>
    <div class="col-12"><label class="form-label" for="h1">Main heading (H1)</label><input class="form-control" id="h1" name="h1" value="<?= e($v('h1')) ?>" maxlength="190"><div class="form-text">Leave empty to use the template's default heading.</div></div>
    <div class="col-12"><label class="form-label" for="content">Intro paragraph</label><textarea class="form-control" id="content" name="content" rows="3" maxlength="600"><?= e($v('content')) ?></textarea><div class="form-text">Shown under the main heading. Plain text, up to 600 characters. Leave empty to use the template's default text.</div></div>
    <div class="col-md-6"><label class="form-label" for="meta_title">SEO title</label><input class="form-control" id="meta_title" name="meta_title" value="<?= e($v('meta_title')) ?>" maxlength="190"><div class="form-text">About 50–60 characters works best in Google results.</div></div>
    <div class="col-md-6"><?= view('admin/_image_select', ['name' => 'og_image_id', 'label' => 'Share image (social media)', 'images' => $media, 'value' => $v('og_image_id')]) ?></div>
    <div class="col-12"><label class="form-label" for="meta_description">Meta description</label><textarea class="form-control" id="meta_description" name="meta_description" rows="2" maxlength="320"><?= e($v('meta_description')) ?></textarea><div class="form-text">About 140–160 characters.</div></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary" type="submit">Save page</button><a class="btn btn-outline-secondary" href="<?= site_url($page['slug'] === 'home' ? '' : $page['slug']) ?>" target="_blank" rel="noopener">View page</a></div>
</form>
