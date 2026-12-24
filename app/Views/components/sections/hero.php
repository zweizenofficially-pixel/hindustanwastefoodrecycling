<?php
/** Hero banner. @var array $s @var array $page */
$wa    = $s['whatsapp'] === '1' ? whatsapp_link() : '';
$title = tok($s['title'] ?: $page['title']);
$btns  = '';
foreach ([1, 2] as $n) {
    if ($s['btn' . $n . '_label'] !== '' && $s['btn' . $n . '_link'] !== '') {
        $btns .= '<a class="btn ' . ($n === 1 ? 'btn-primary' : 'btn-light-outline') . '" href="' . e(href($s['btn' . $n . '_link'])) . '">' . e(tok($s['btn' . $n . '_label'])) . ($n === 1 ? ' ' . icon('arrow') : '') . '</a>';
    }
}
if ($wa) {
    $btns .= '<a class="btn btn-light-outline" href="' . e($wa) . '" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="hero">' . icon('whatsapp') . ' WhatsApp Us</a>';
}
$hasImage = $s['image'] !== '' && is_file(FCPATH . $s['image']);
?>
<?php if ($s['variant'] === 'home'): ?>
<section<?= \App\Libraries\Sections::attrs($s, 'hero hero-home') ?>>
  <div class="hero-orbs" aria-hidden="true"><span></span><span></span><span></span></div>
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-7 hero-anim">
        <?php if ($s['eyebrow'] !== ''): ?><span class="eyebrow on-dark"><?= e(tok($s['eyebrow'])) ?></span><?php endif ?>
        <h1 class="mb-4"><?= e($title) ?></h1>
        <?php if ($s['text'] !== ''): ?><p class="lead mb-0"><?= e(tok($s['text'])) ?></p><?php endif ?>
        <?php if ($btns): ?><div class="d-flex flex-wrap gap-3 mt-4 pt-1"><?= $btns ?></div><?php endif ?>
        <?php if ($s['points']): ?><ul class="hero-points"><?php foreach ($s['points'] as $p): ?><li><?= icon('check') ?> <?= e(tok($p)) ?></li><?php endforeach ?></ul><?php endif ?>
      </div>
      <?php if ($hasImage || $s['scene'] !== ''): ?>
      <div class="col-lg-5 d-none d-lg-block">
        <div class="hero-visual-wrap" data-parallax="0.06">
          <div class="hero-visual">
            <?= $hasImage ? component('media', ['src' => $s['image'], 'alt' => $s['image_alt'], 'ratio' => '4x5', 'eager' => true]) : component('scene', ['scene' => $s['scene'], 'class' => 'hero-scene']) ?>
          </div>
          <?php if ($s['flow_card'] === '1'): ?>
          <div class="hero-float-card" aria-hidden="true">
            <span><?= icon('truck') ?> Collect</span><span class="hfc-arrow"></span><span><?= icon('flame') ?> Biogas</span><span class="hfc-arrow"></span><span><?= icon('sprout') ?> Soil</span>
          </div>
          <?php endif ?>
        </div>
      </div>
      <?php endif ?>
    </div>
  </div>
</section>
<?php else: ?>
<?php $crumbs = $page['slug'] === 'home' ? [] : [[$page['title'], $page['slug']]]; ?>
<section<?= \App\Libraries\Sections::attrs($s, 'hero hero-inner') ?>>
  <?php if ($hasImage): ?><div class="hero-media"><picture><?php if ($srcset = webp_srcset($s['image'])): ?><source srcset="<?= e($srcset) ?>" sizes="100vw" type="image/webp"><?php endif ?><img src="<?= asset($s['image']) ?>" alt="<?= e($s['image_alt']) ?>" fetchpriority="high"></picture></div><?php endif ?>
  <div class="container">
    <?= component('breadcrumb', ['crumbs' => $crumbs]) ?>
    <div class="row g-4 align-items-center">
      <div class="<?= $s['scene'] === '' ? 'col-lg-8' : 'col-lg-7' ?>">
        <?php if ($s['eyebrow'] !== ''): ?><span class="eyebrow on-dark"><?= e(tok($s['eyebrow'])) ?></span><?php endif ?>
        <h1 class="mb-3"><?= e($title) ?></h1>
        <?php if ($s['text'] !== ''): ?><p class="lead mb-0"><?= e(tok($s['text'])) ?></p><?php endif ?>
        <?php if ($s['points']): ?><ul class="hero-points"><?php foreach ($s['points'] as $p): ?><li><?= icon('check') ?> <?= e(tok($p)) ?></li><?php endforeach ?></ul><?php endif ?>
        <?php if ($btns): ?><div class="d-flex flex-wrap gap-3 mt-4"><?= $btns ?></div><?php endif ?>
      </div>
      <?php if ($s['scene'] !== ''): ?><div class="col-lg-5"><?= component('scene', ['scene' => $s['scene'], 'class' => 'hero-scene']) ?></div><?php endif ?>
    </div>
  </div>
</section>
<?php endif ?>
