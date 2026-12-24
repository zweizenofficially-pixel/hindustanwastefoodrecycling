<?php
/** One item rendered as a card, tile or process step. @var array $it @var string $style */
$title = tok($it['title']); $text = tok($it['text']); $link = $it['link'];
$photo = ($it['image'] ?? '') !== '' && is_file(FCPATH . $it['image']) ? $it['image'] : '';
?>
<?php if ($style === 'service'): ?>
<article class="service-card<?= $photo ? ' has-photo' : '' ?>" data-reveal>
  <?php if ($photo): ?><?= component('media', ['src' => $photo, 'alt' => $it['image_alt'] ?? '', 'ratio' => '3x2', 'sizes' => '(min-width: 992px) 33vw, 100vw']) ?><?php elseif ($it['motif'] !== ''): ?><div class="card-motif"><?= component('motif', ['motif' => $it['motif']]) ?></div><?php else: ?><div class="card-icon"><?= icon($it['icon'] ?: 'recycle') ?></div><?php endif ?>
  <h3><?= e($title) ?></h3>
  <?php if ($text !== ''): ?><p><?= e($text) ?></p><?php endif ?>
  <?php if ($link !== ''): ?><a class="link-arrow stretched-link" href="<?= e(href($link)) ?>"><?= e(tok($it['link_text'] ?: 'Learn more')) ?> <?= icon('arrow') ?></a><?php endif ?>
</article>
<?php elseif ($style === 'flow'): ?>
<div class="flow-item" data-reveal><?php if ($it['motif'] !== ''): ?><?= component('motif', ['motif' => $it['motif']]) ?><?php endif ?><h3><?= e($title) ?></h3><?php if ($text !== ''): ?><p><?= e($text) ?></p><?php endif ?><?php if ($link !== ''): ?><a class="link-arrow" href="<?= e(href($link)) ?>"><?= e(tok($it['link_text'] ?: 'Learn more')) ?> <?= icon('arrow') ?></a><?php endif ?></div>
<?php else: ?>
<<?= $link !== '' ? 'a href="' . e(href($link)) . '"' : 'div' ?> class="tile<?= $link !== '' ? ' text-decoration-none' : '' ?>" data-reveal><?php if ($it['motif'] !== ''): ?><?= component('motif', ['motif' => $it['motif'], 'small' => true]) ?><?php else: ?><?= icon($it['icon'] ?: 'check') ?><?php endif ?><h3><?= e($title) ?></h3><?php if ($text !== ''): ?><p><?= e($text) ?></p><?php endif ?></<?= $link !== '' ? 'a' : 'div' ?>>
<?php endif ?>
