<?php
/** Image grid with category buttons and a larger preview (app.js); without JS each photo opens as a file. @var array $s @var string $attrs */
$cols  = ['2' => 'col-md-6', '3' => 'col-sm-6 col-lg-4', '4' => 'col-6 col-lg-3'][$s['columns']] ?? 'col-sm-6 col-lg-4';
$items = array_filter($s['items'], static fn ($i) => $i['image'] !== '');
$cats  = array_values(array_unique(array_filter(array_map(static fn ($i) => $i['category'] ?? '', $items))));
$sizes = ['2' => '(min-width: 768px) 50vw, 100vw', '4' => '(min-width: 992px) 25vw, 50vw'][$s['columns']] ?? '(min-width: 992px) 33vw, (min-width: 576px) 50vw, 100vw';
?>
<section<?= $attrs ?>>
  <div class="container" data-gallery>
    <?= component('sections/_head', ['s' => $s]) ?>
    <?php if (count($cats) > 1): ?>
      <div class="gallery-filter d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter photos by category">
        <button type="button" class="chip active" data-filter="" aria-pressed="true">All photos</button>
        <?php foreach ($cats as $c): ?><button type="button" class="chip" data-filter="<?= e($c) ?>" aria-pressed="false"><?= e($c) ?></button><?php endforeach ?>
      </div>
    <?php endif ?>
    <div class="row g-4">
      <?php foreach ($items as $it): ?>
        <div class="<?= $cols ?>" data-category="<?= e($it['category'] ?? '') ?>">
          <a class="gallery-item" href="<?= asset($it['image']) ?>" data-lightbox data-caption="<?= e(tok($it['caption'] ?: $it['alt'])) ?>">
            <?= component('media', ['src' => $it['image'], 'alt' => $it['alt'], 'sizes' => $sizes]) ?>
          </a>
          <?php if ($it['caption'] !== ''): ?><p class="gallery-caption mt-2 mb-0"><?= e(tok($it['caption'])) ?></p><?php endif ?>
          <?php if (($it['credit'] ?? '') !== ''): ?><p class="gallery-credit mb-0">Photo: <?php if (($it['credit_link'] ?? '') !== ''): ?><a href="<?= e(href($it['credit_link'])) ?>" target="_blank" rel="noopener nofollow"><?= e($it['credit']) ?></a><?php else: ?><?= e($it['credit']) ?><?php endif ?></p><?php endif ?>
        </div>
      <?php endforeach ?>
    </div>
    <?php if (($s['note'] ?? '') !== ''): ?><p class="note-box mt-5 mb-0"><?= e(tok($s['note'])) ?></p><?php endif ?>
    <?php if (($s['btn_label'] ?? '') !== '' && ($s['btn_link'] ?? '') !== ''): ?><p class="text-center mt-5 mb-0"><a class="btn btn-outline-forest" href="<?= e(href($s['btn_link'])) ?>"><?= e(tok($s['btn_label'])) ?> <?= icon('arrow') ?></a></p><?php endif ?>

    <div class="modal fade gallery-modal" tabindex="-1" aria-label="Photo preview" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl"><div class="modal-content">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        <img src="data:," alt="" data-lightbox-img>
        <div class="d-flex align-items-center justify-content-between gap-3 p-3">
          <button type="button" class="slider-arrow slider-prev" data-step="-1" aria-label="Previous photo"><?= icon('arrow') ?></button>
          <p class="mb-0 text-center" data-lightbox-caption aria-live="polite"></p>
          <button type="button" class="slider-arrow slider-next" data-step="1" aria-label="Next photo"><?= icon('arrow') ?></button>
        </div>
      </div></div>
    </div>
  </div>
</section>
