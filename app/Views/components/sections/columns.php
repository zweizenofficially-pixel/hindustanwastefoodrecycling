<?php /** Text blocks side by side. @var array $s @var string $attrs */ $n = max(1, min(3, count($s['items']))); ?>
<section<?= $attrs ?>>
  <div class="container">
    <div class="row g-5">
      <?php foreach ($s['items'] as $it): ?>
        <div class="col-lg-<?= 12 / $n ?>">
          <?php if ($it['eyebrow'] !== ''): ?><span class="eyebrow"><?= e(tok($it['eyebrow'])) ?></span><?php endif ?>
          <?php if ($it['title'] !== ''): ?><h2 class="mb-3"><?= e(tok($it['title'])) ?></h2><?php endif ?>
          <?php if ($it['text'] !== ''): ?><p<?= $it['link'] === '' ? ' class="mb-0"' : '' ?>><?= nl2br(e(tok($it['text']))) ?></p><?php endif ?>
          <?php if ($it['link'] !== ''): ?><a class="link-arrow" href="<?= e(href($it['link'])) ?>"><?= e(tok($it['link_text'] ?: 'Learn more')) ?> <?= icon('arrow') ?></a><?php endif ?>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>
