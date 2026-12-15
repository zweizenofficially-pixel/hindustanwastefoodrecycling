<div class="row g-2">
  <div class="col-md-6"><label class="form-label small" for="<?= $prefix ?>name">Name</label><input class="form-control form-control-sm" id="<?= $prefix ?>name" name="name" value="<?= e($c['name']) ?>" maxlength="120" required></div>
  <div class="col-md-6"><label class="form-label small" for="<?= $prefix ?>slug">URL slug</label><input class="form-control form-control-sm" id="<?= $prefix ?>slug" name="slug" value="<?= e($c['slug']) ?>" maxlength="120" data-slug-from="<?= $prefix ?>name"></div>
  <div class="col-12"><label class="form-label small" for="<?= $prefix ?>desc">Description</label><textarea class="form-control form-control-sm" id="<?= $prefix ?>desc" name="description" rows="2"><?= e($c['description'] ?? '') ?></textarea></div>
  <div class="col-md-6"><label class="form-label small" for="<?= $prefix ?>mt">SEO title</label><input class="form-control form-control-sm" id="<?= $prefix ?>mt" name="meta_title" value="<?= e($c['meta_title'] ?? '') ?>" maxlength="190"></div>
  <div class="col-md-6"><label class="form-label small" for="<?= $prefix ?>so">Sort order</label><input class="form-control form-control-sm" type="number" id="<?= $prefix ?>so" name="sort_order" value="<?= (int) $c['sort_order'] ?>"></div>
  <div class="col-12"><label class="form-label small" for="<?= $prefix ?>md">Meta description</label><input class="form-control form-control-sm" id="<?= $prefix ?>md" name="meta_description" value="<?= e($c['meta_description'] ?? '') ?>" maxlength="320"></div>
</div>
