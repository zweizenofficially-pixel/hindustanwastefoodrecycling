<?php
/** @var string $icon @var string $title @var string $text @var string $path @var string $linkText @var string $motif optional animated icon (components/motif) */
?>
<article class="service-card" data-reveal>
  <?php if (! empty($motif)): ?><div class="card-motif"><?= component('motif', ['motif' => $motif]) ?></div><?php else: ?><div class="card-icon"><?= icon($icon ?? 'recycle') ?></div><?php endif ?>
  <h3><?= e($title) ?></h3>
  <p><?= e($text) ?></p>
  <?php if (! empty($path)): ?>
    <a class="link-arrow stretched-link" href="<?= site_url($path) ?>"><?= e($linkText ?? 'Learn more') ?> <?= icon('arrow') ?></a>
  <?php endif ?>
</article>
