<?php
/** Logo strip: only items with a logo image are shown; hidden when there are none. @var array $s @var string $attrs */
$items = array_values(array_filter($s['items'], static fn ($it) => ($it['image'] ?? '') !== ''));
if (! $items) {
    return;
}
?>
<section<?= $attrs ?>>
  <div class="container">
    <?= component('sections/_head', ['s' => $s]) ?>
    <ul class="logo-strip list-unstyled" data-reveal-group>
      <?php foreach ($items as $it): ?>
        <li data-reveal>
          <?php $img = '<img src="' . asset($it['image']) . '" alt="' . e($it['name']) . '" loading="lazy">'; ?>
          <?= $it['link'] !== '' ? '<a href="' . e($it['link']) . '" target="_blank" rel="noopener">' . $img . '</a>' : $img ?>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
