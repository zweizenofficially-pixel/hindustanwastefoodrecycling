<?php
use App\Libraries\Sections;
use App\Libraries\Theme;

$v    = static fn (string $f) => old($f, $page[$f] ?? '');
$url  = site_url($page['slug'] === 'home' ? '' : $page['slug']);
$font = array_map(static fn ($f) => $f[0], Theme::FONTS);
?>
<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Sections, search engine details and this page's own fonts and colours.</p></div>
  <div class="head-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/pages') ?>">← Pages</a> <a class="btn btn-sm btn-outline-secondary" href="<?= $url ?>" target="_blank" rel="noopener">View page ↗</a></div>
</div>
<form method="post" action="<?= site_url('admin/pages/' . $page['id']) ?>" id="page-form" data-builder><?= csrf_field() ?>
  <datalist id="page-links">
    <?php foreach (array_merge(['/'], \App\Controllers\Pages::SLUGS, ['knowledge-centre', '#request', '#partner']) as $l): ?><option value="<?= e($l === 'home' ? '/' : $l) ?>"><?php endforeach ?>
  </datalist>

  <ul class="nav nav-tabs" role="tablist">
    <?php foreach (($builder ? ['sections' => 'Page sections'] : []) + ['seo' => 'Page and SEO', 'design' => 'Page design'] as $k => $l): ?>
      <li class="nav-item" role="presentation"><button class="nav-link<?= $k === ($builder ? 'sections' : 'seo') ? ' active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-<?= $k ?>" type="button" role="tab"><?= $l ?></button></li>
    <?php endforeach ?>
  </ul>
  <div class="tab-content panel rounded-top-0 border-top-0 mb-3">
    <?php if ($builder): ?>
    <div class="tab-pane fade show active" id="tab-sections" role="tabpanel">
      <p class="small text-muted">Each block below is one section of the page, top to bottom. Click a section to edit its text, images and links. Use the switch to hide a section without deleting it, the arrows to reorder, and <em>Add section</em> to insert a new one. In any text you can write <code>{service_areas}</code>, <code>{company}</code>, <code>{phone}</code> or <code>{email}</code> to show the value from Settings.</p>
      <nav class="sec-pills" data-sec-pills aria-label="Jump to a section"></nav>
      <div id="sections" data-sections>
        <?php foreach ($sections as $i => $s): ?>
          <?php if (isset(Sections::types()[$s['type'] ?? ''])): ?><?= bf_section('s' . $i, $s, $ctx) ?><?php endif ?>
        <?php endforeach ?>
      </div>
      <div class="add-section d-flex flex-wrap gap-2 align-items-center mt-3">
        <select class="form-select form-select-sm w-auto" data-new-type aria-label="Section type">
          <?php foreach (Sections::types() as $type => $info): ?><option value="<?= $type ?>"><?= e($info['label']) ?></option><?php endforeach ?>
        </select>
        <button class="btn btn-sm btn-primary" type="button" data-add-section>+ Add section</button>
        <span class="small text-muted">New sections are added at the end; move them with the arrows.</span>
      </div>
      <?php foreach (array_keys(Sections::types()) as $type): ?>
        <template id="tpl-<?= $type ?>"><?= bf_section('__S__', Sections::blank($type), $ctx + ['open' => true]) ?></template>
      <?php endforeach ?>
    </div>
    <?php endif ?>

    <div class="tab-pane fade<?= $builder ? '' : ' show active' ?>" id="tab-seo" role="tabpanel">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="title">Page name</label><input class="form-control" id="title" name="title" value="<?= e($v('title')) ?>" maxlength="190" required><div class="form-text">Used in the admin, breadcrumb and as the default heading.</div></div>
        <div class="col-md-6"><label class="form-label" for="status">Status</label>
          <select class="form-select" id="status" name="status"<?= $page['slug'] === 'home' ? ' disabled' : '' ?>>
            <?php foreach (['published' => 'Published', 'draft' => 'Draft (hidden, returns 404)'] as $k => $l): ?><option value="<?= $k ?>"<?= $v('status') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?>
          </select>
          <?php if ($page['slug'] === 'home'): ?><input type="hidden" name="status" value="published"><div class="form-text">The home page is always published.</div><?php endif ?>
        </div>
        <div class="col-md-6"><label class="form-label" for="meta_title">SEO title</label><input class="form-control" id="meta_title" name="meta_title" value="<?= e($v('meta_title')) ?>" maxlength="190"><div class="form-text">About 50–60 characters works best in Google results.</div></div>
        <div class="col-md-6"><?= view('admin/_image_select', ['name' => 'og_image_id', 'label' => 'Share image (social media)', 'images' => $media, 'value' => $v('og_image_id')]) ?></div>
        <div class="col-12"><label class="form-label" for="meta_description">Meta description</label><textarea class="form-control" id="meta_description" name="meta_description" rows="2" maxlength="320"><?= e($v('meta_description')) ?></textarea><div class="form-text">About 140–160 characters.</div></div>
      </div>
    </div>

    <div class="tab-pane fade" id="tab-design" role="tabpanel">
      <p class="small text-muted">Overrides for this page only. Leave a field on <em>Default</em> to use the site-wide <a href="<?= site_url('admin/theme') ?>">Theme</a>.</p>
      <div class="row g-3">
        <?php foreach (Theme::PAGE_FIELDS as $key => [$type, $label]): ?>
          <?= bf_field($key, $type === 'font' ? ['type' => 'select', 'label' => $label, 'options' => $font] : ['type' => 'color', 'label' => $label], 'design_' . $key, $design[$key] ?? '') ?>
        <?php endforeach ?>
      </div>
    </div>
  </div>
  <div class="save-bar save-bar-full"><button class="btn btn-primary btn-lg" type="submit">✓ Save page</button><span class="small text-muted">Changes go live as soon as you save.</span></div>
  <?php if ($builder): ?><input type="hidden" name="builder" value="1"><!-- keep last: if PHP cuts off an oversized post, the sections stay unchanged --><?php endif ?>
</form>
