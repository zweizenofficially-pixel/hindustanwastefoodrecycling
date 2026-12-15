<?php /** @var string $name @var string $label @var array $images id => label @var int|null $value */ ?>
<label class="form-label" for="<?= e($name) ?>"><?= e($label) ?></label>
<select class="form-select" id="<?= e($name) ?>" name="<?= e($name) ?>">
  <option value="">None</option>
  <?php foreach ($images as $id => $text): ?><option value="<?= $id ?>"<?= (int) $value === (int) $id ? ' selected' : '' ?>><?= e($text) ?> (#<?= $id ?>)</option><?php endforeach ?>
</select>
<div class="form-text">Upload images in the <a href="<?= site_url('admin/media') ?>">media library</a> first.</div>
