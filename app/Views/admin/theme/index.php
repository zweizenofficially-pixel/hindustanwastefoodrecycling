<?php
use App\Libraries\Theme;

$val   = static fn (string $k) => (string) old($k, $values[$k] ?? '');
$fonts = array_map(static fn ($f) => $f[0], Theme::FONTS);
$groups = [];
foreach (Theme::COLORS as $key => [$label, $group]) {
    $groups[$group][$key] = $label;
}
?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Design for the whole website. Leave any field on <em>Default</em> or empty to keep the original design. Individual pages can override fonts and colours under <a href="<?= site_url('admin/pages') ?>">Pages</a> › Page design.</p></div>
  <div class="head-actions"><a class="btn btn-sm btn-outline-secondary" href="<?= base_url() ?>" target="_blank" rel="noopener">View site ↗</a></div>
</div>
<form method="post" action="<?= site_url('admin/theme') ?>"><?= csrf_field() ?>
  <fieldset class="panel mb-4">
    <legend class="h5">Typography</legend>
    <p class="small text-muted">Sizes accept px, rem or em (e.g. <code>48px</code> or <code>3rem</code>). The mobile size applies to screens under 768 px wide.</p>
    <div class="row g-3">
      <?php foreach (Theme::ELEMENTS as $el => [$label]): ?>
        <div class="col-xl-6">
          <div class="theme-el">
            <div class="fw-semibold mb-2"><?= e($label) ?></div>
            <div class="row g-2">
              <?= bf_field('f', ['type' => 'select', 'label' => 'Font', 'options' => $fonts, 'col' => 'col-sm-6'], "theme_{$el}_font", $val("theme_{$el}_font")) ?>
              <?= bf_field('w', ['type' => 'select', 'label' => 'Weight', 'options' => Theme::WEIGHTS, 'col' => 'col-sm-6'], "theme_{$el}_weight", $val("theme_{$el}_weight")) ?>
              <?= bf_field('s', ['type' => 'text', 'label' => 'Size (desktop)', 'col' => 'col-sm-4'], "theme_{$el}_size", $val("theme_{$el}_size")) ?>
              <?= bf_field('m', ['type' => 'text', 'label' => 'Size (mobile)', 'col' => 'col-sm-4'], "theme_{$el}_size_m", $val("theme_{$el}_size_m")) ?>
              <?= bf_field('c', ['type' => 'color', 'label' => 'Colour', 'col' => 'col-sm-4'], "theme_{$el}_color", $val("theme_{$el}_color")) ?>
            </div>
          </div>
        </div>
      <?php endforeach ?>
    </div>
  </fieldset>

  <?php foreach ($groups as $group => $fields): ?>
    <fieldset class="panel mb-4">
      <legend class="h5"><?= e($group) ?></legend>
      <div class="row g-3">
        <?php foreach ($fields as $key => $label): ?>
          <?= bf_field($key, ['type' => 'color', 'label' => $label, 'col' => 'col-sm-6 col-lg-4'], 'theme_c_' . $key, $val('theme_c_' . $key)) ?>
        <?php endforeach ?>
        <?php if ($group === 'Buttons'): ?>
          <?= bf_field('r', ['type' => 'select', 'label' => 'Button corners', 'options' => Theme::RADIUS, 'col' => 'col-sm-6 col-lg-4'], 'theme_btn_radius', $val('theme_btn_radius')) ?>
        <?php endif ?>
      </div>
    </fieldset>
  <?php endforeach ?>

  <div class="save-bar d-flex flex-wrap gap-2 align-items-center">
    <button class="btn btn-primary" type="submit">Save theme</button>
    <button class="btn btn-outline-danger" type="submit" name="reset" value="1" formnovalidate data-confirm-click="Reset every font and colour to the original design?">Reset to original design</button>
  </div>
</form>
