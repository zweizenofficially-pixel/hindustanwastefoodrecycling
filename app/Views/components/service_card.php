<?php
/** @var string $icon @var string $title @var string $text @var string $path @var string $linkText */
?>
<article class="service-card" data-reveal>
  <div class="card-icon"><?= icon($icon ?? 'recycle') ?></div>
  <h3><?= e($title) ?></h3>
  <p><?= e($text) ?></p>
  <?php if (! empty($path)): ?>
    <a class="link-arrow stretched-link" href="<?= site_url($path) ?>"><?= e($linkText ?? 'Learn more') ?> <?= icon('arrow') ?></a>
  <?php endif ?>
</article>
