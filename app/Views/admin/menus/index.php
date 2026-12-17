<?php use App\Libraries\Menus; $f = Menus::fields(); ?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Links can be a page address (<code>about-us</code>), a section on a page (<code>food-waste-collection#request</code>) or a full web address. Fonts and colours of the menu are under <a href="<?= site_url('admin/theme') ?>">Theme</a>.</p></div>
  <div class="head-actions"><a class="btn btn-sm btn-outline-secondary" href="<?= base_url() ?>" target="_blank" rel="noopener">View site ↗</a></div>
</div>
<form method="post" action="<?= site_url('admin/menus') ?>" data-builder><?= csrf_field() ?>
  <datalist id="page-links"><?php foreach (array_merge(['/'], \App\Controllers\Pages::SLUGS, ['knowledge-centre']) as $l): ?><option value="<?= e($l === 'home' ? '/' : $l) ?>"><?php endforeach ?></datalist>
  <?php foreach (['Header' => ['header_logo', 'header_logo_height', 'menu_header', 'header_cta_label', 'header_cta_link'], 'Top bar' => ['topbar_show', 'topbar_text'], 'Footer' => ['footer_col1_title', 'menu_footer_1', 'footer_col2_title', 'menu_footer_2', 'footer_bottom_text']] as $group => $keys): ?>
    <fieldset class="panel mb-4">
      <legend class="h5"><?= $group ?></legend>
      <div class="row g-3">
        <?php foreach ($keys as $key): ?><?= bf_field($key, $f[$key], $key, $values[$key], $ctx) ?><?php endforeach ?>
      </div>
    </fieldset>
  <?php endforeach ?>
  <div class="save-bar"><button class="btn btn-primary" type="submit">Save menus</button></div>
</form>
