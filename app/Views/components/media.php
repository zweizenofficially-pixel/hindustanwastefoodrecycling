<?php
/**
 * Photo slot. Renders the photo when public/{src} exists (and a .webp twin, if present);
 * otherwise a branded placeholder panel, so pages look finished before photography is supplied.
 * @var string      $src    e.g. assets/images/photos/collection.jpg
 * @var string      $alt
 * @var string      $icon   placeholder icon
 * @var string      $ratio  4x3 (default), 3x2, 16x9, 1x1 or 4x5
 * @var string|null $credit photo credit (stock images)
 * @var string      $sizes  how wide the photo is shown (default: half the screen on desktop)
 * @var bool        $eager  load immediately (above the fold)
 */
$ratio = in_array($ratio ?? "", ["4x3", "3x2", "16x9", "1x1", "4x5"], true) ? $ratio : "4x3";
$file  = FCPATH . ltrim($src ?? '', '/');
$webp  = webp_srcset($src ?? '');
?>
<figure class="media-card mb-0 ar-<?= $ratio ?>">
  <?php if (! empty($src) && is_file($file)): ?>
    <?php [$w, $h] = getimagesize($file); ?>
    <picture>
      <?php if ($webp !== ''): ?><source srcset="<?= e($webp) ?>" sizes="<?= e($sizes ?? '(min-width: 992px) 50vw, 100vw') ?>" type="image/webp"><?php endif ?>
      <img src="<?= asset($src) ?>" alt="<?= e($alt ?? '') ?>" width="<?= $w ?>" height="<?= $h ?>"<?= ! empty($eager) ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"' ?>>
    </picture>
    <?php if (! empty($credit)): ?><figcaption class="media-credit"><?= e($credit) ?></figcaption><?php endif ?>
  <?php else: ?>
    <div class="media-fallback" role="img" aria-label="<?= e($alt ?? '') ?>">
      <?= icon($icon ?? 'recycle') ?>
    </div>
  <?php endif ?>
</figure>
