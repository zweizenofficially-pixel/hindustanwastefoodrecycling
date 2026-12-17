<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Images for pages, sections and blog posts. Copy an image's path into any image field.</p></div>
</div>
<form class="panel mb-4" method="post" action="<?= site_url('admin/media') ?>" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="row g-3 align-items-end">
    <div class="col-md-5"><label class="form-label" for="images">Images (JPG, PNG or WebP, up to 5 MB each)</label><input class="form-control" type="file" id="images" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple required></div>
    <div class="col-md-5"><label class="form-label" for="alt_text">Alt text (describe the image)</label><input class="form-control" id="alt_text" name="alt_text" maxlength="255" placeholder="e.g. Food waste bins at a hotel kitchen"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Upload</button></div>
  </div>
  <div class="form-text">Large images are resized to 2400 px wide, and a WebP copy is made automatically.</div>
</form>
<?php if (! $items): ?>
  <div class="panel text-muted">No images uploaded yet.</div>
<?php else: ?>
<div class="row g-3">
  <?php foreach ($items as $m): ?>
    <div class="col-6 col-md-4 col-xl-3">
      <div class="panel p-2 h-100">
        <img class="media-thumb mb-2" src="<?= asset($m['webp_path'] ?: $m['path']) ?>" alt="<?= e($m['alt_text'] ?? '') ?>" loading="lazy">
        <div class="small text-truncate" title="<?= e($m['original_name']) ?>">#<?= $m['id'] ?> · <?= e($m['original_name']) ?></div>
        <div class="small text-muted mb-2"><?= (int) $m['width'] ?>×<?= (int) $m['height'] ?> · <?= number_format($m['size_bytes'] / 1024) ?> KB</div>
        <form method="post" action="<?= site_url('admin/media/' . $m['id']) ?>" class="d-flex gap-1 mb-1"><?= csrf_field() ?>
          <label class="visually-hidden" for="alt<?= $m['id'] ?>">Alt text</label>
          <input class="form-control form-control-sm" id="alt<?= $m['id'] ?>" name="alt_text" value="<?= e($m['alt_text'] ?? '') ?>" maxlength="255" placeholder="Alt text">
          <button class="btn btn-sm btn-outline-secondary" type="submit">Save</button>
        </form>
        <form method="post" action="<?= site_url('admin/media/' . $m['id'] . '/delete') ?>" data-confirm="Delete this image? Pages and posts using it will show no image."><?= csrf_field() ?>
          <button class="btn btn-sm btn-link text-danger p-0" type="submit">Delete</button>
        </form>
      </div>
    </div>
  <?php endforeach ?>
</div>
<div class="mt-3"><?= $pager->links('default', 'bootstrap') ?></div>
<?php endif ?>
