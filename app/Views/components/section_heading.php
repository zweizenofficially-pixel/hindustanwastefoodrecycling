<?php
/** @var string $eyebrow @var string $title @var string|null $intro @var bool $center @var string $tag (h2) */
$tag ??= 'h2';
?>
<div class="section-head<?= ! empty($center) ? ' text-center' : '' ?>" data-reveal>
  <?php if (! empty($eyebrow)): ?><span class="eyebrow"><?= e($eyebrow) ?></span><?php endif ?>
  <<?= $tag ?> class="mb-3"><?= e($title) ?></<?= $tag ?>>
  <?php if (! empty($intro)): ?><p class="lead mb-0"><?= e($intro) ?></p><?php endif ?>
</div>
