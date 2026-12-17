<?php /** Heading + formatted text. @var array $s @var string $attrs */ ?>
<section<?= $attrs ?>>
  <div class="container">
    <div class="prose mx-auto">
      <?php if ($s['eyebrow'] !== ''): ?><span class="eyebrow"><?= e(tok($s['eyebrow'])) ?></span><?php endif ?>
      <?php if ($s['title'] !== ''): ?><h2 class="mb-3 mt-0"><?= e(tok($s['title'])) ?></h2><?php endif ?>
      <?= tok($s['body'], true) ?>
    </div>
  </div>
</section>
