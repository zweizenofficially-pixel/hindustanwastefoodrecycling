<?php
/** Text column beside an image, illustration, form or tiles. @var array $s @var string $attrs */
$aside = $s['aside'];
$w     = (int) $s['width'];
$hasImage = $s['image'] !== '' && is_file(FCPATH . $s['image']);
if ($aside === 'image' && ! $hasImage) { $aside = 'none'; }
if ($aside === 'scene' && $s['scene'] === '') { $aside = 'none'; }
$full  = $aside === 'none';
$align = in_array($aside, ['form', 'tiles'], true) ? '' : ' align-items-center';
?>
<section<?= $attrs ?>>
  <div class="container">
    <div class="row g-5<?= $align ?>">
      <div class="<?= $full ? 'col-12' : 'col-lg-' . (12 - $w) . ($s['side'] === 'left' ? ' order-lg-2' : '') ?>">
        <?= component('sections/_head', ['s' => $s]) ?>
        <?php if ($s['body'] !== ''): ?><div class="sec-body"><?= tok($s['body'], true) ?></div><?php endif ?>
        <?php if ($s['bullets']): ?><ul class="check-list mt-4"><?php foreach ($s['bullets'] as $b): ?><li><?= e(tok($b)) ?></li><?php endforeach ?></ul><?php endif ?>
        <?php if ($s['items'] && $s['list_style'] === 'steps'): ?>
          <div class="d-grid gap-4 steps-line steps-motif" data-reveal-group>
            <?php foreach ($s['items'] as $n => $it): ?>
              <div class="step step-motif" data-reveal>
                <span class="motif-wrap"><span class="step-badge"><?= $n + 1 ?></span><?php if ($it['motif'] !== ''): ?><?= component('motif', ['motif' => $it['motif']]) ?><?php endif ?></span>
                <div><h3 class="h5 mb-1"><?= e(tok($it['title'])) ?></h3><?php if ($it['text'] !== ''): ?><p class="mb-0 text-muted-hw"><?= e(tok($it['text'])) ?></p><?php endif ?></div>
              </div>
            <?php endforeach ?>
          </div>
        <?php elseif ($s['items'] && $s['list_style'] === 'motif_list'): ?>
          <div class="d-grid gap-3 mb-4" data-reveal-group>
            <?php foreach ($s['items'] as $it): ?>
              <div class="d-flex align-items-center gap-3" data-reveal><?php if ($it['motif'] !== ''): ?><?= component('motif', ['motif' => $it['motif'], 'small' => true]) ?><?php else: ?><?= icon($it['icon'] ?: 'check') ?><?php endif ?><span class="fw-semibold"><?= e(tok($it['title'])) ?></span></div>
            <?php endforeach ?>
          </div>
        <?php elseif ($s['items'] && $s['list_style'] === 'link_tiles'): ?>
          <div class="d-grid gap-3"><?php foreach ($s['items'] as $it): ?><?= component('sections/_card', ['it' => $it, 'style' => 'tile']) ?><?php endforeach ?></div>
        <?php endif ?>
        <?php if ($s['note'] !== ''): ?><p class="note-box mt-4 mb-0"><?= e(tok($s['note'])) ?></p><?php endif ?>
        <?php if ($s['btn_label'] !== '' && $s['btn_link'] !== ''): ?>
          <a class="btn <?= $s['btn_style'] === 'outline' ? 'btn-outline-forest' : 'btn-primary' ?> mt-3" href="<?= e(href($s['btn_link'])) ?>"><?= e(tok($s['btn_label'])) ?> <?= icon('arrow') ?></a>
        <?php endif ?>
        <?php if ($s['text_scene'] !== ''): ?><div class="mt-4"><?= component('scene', ['scene' => $s['text_scene']]) ?></div><?php endif ?>
      </div>
      <?php if (! $full): ?>
      <div class="col-lg-<?= $w ?><?= $s['side'] === 'left' ? ' order-lg-1' : '' ?>"<?= $aside === 'scene' ? ' data-reveal' : '' ?>>
        <?php if ($aside === 'image'): ?>
          <?= component('media', ['src' => $s['image'], 'alt' => $s['image_alt']]) ?>
        <?php elseif ($aside === 'scene'): ?>
          <?= component('scene', ['scene' => $s['scene']]) ?>
        <?php elseif ($aside === 'form'): ?>
          <?= component('enquiry_panel', ['form' => $s['form'], 'title' => tok($s['form_title'] ?: 'Send an enquiry'), 'intro' => tok($s['form_intro'])]) ?>
        <?php else: ?>
          <div class="row g-3" data-reveal-group>
            <?php foreach ($s['items'] as $it): ?><div class="col-sm-6"><?= component('sections/_card', ['it' => $it, 'style' => 'tile']) ?></div><?php endforeach ?>
          </div>
        <?php endif ?>
      </div>
      <?php endif ?>
    </div>
  </div>
</section>
