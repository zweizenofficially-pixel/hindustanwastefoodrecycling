<?php /** Image grid. @var array $s @var string $attrs */ $cols = ['2' => 'col-md-6', '3' => 'col-md-6 col-lg-4', '4' => 'col-6 col-lg-3'][$s['columns']] ?? 'col-md-6 col-lg-4'; ?>
<section<?= $attrs ?>>
  <div class="container">
    <?= component('sections/_head', ['s' => $s]) ?>
    <div class="row g-4" data-reveal-group>
      <?php foreach ($s['items'] as $it): ?>
        <?php if ($it['image'] === '') { continue; } ?>
        <div class="<?= $cols ?>" data-reveal>
          <?= component('media', ['src' => $it['image'], 'alt' => $it['alt']]) ?>
          <?php if ($it['caption'] !== ''): ?><p class="small text-muted-hw mt-2 mb-0"><?= e(tok($it['caption'])) ?></p><?php endif ?>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>
