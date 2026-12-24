<?php
/**
 * Inner-page hero with breadcrumb.
 * @var string      $eyebrow
 * @var string      $title       the page H1
 * @var string|null $description
 * @var array       $crumbs      see components/breadcrumb
 * @var string|null $image       optional background image path (under public/)
 * @var string|null $imageAlt
 * @var string|null $actions     HTML for buttons
 * @var string|null $scene       optional animated illustration (components/scene)
 */
?>
<section class="hero hero-inner">
  <?php if (! empty($image) && is_file(FCPATH . ltrim($image, '/'))): ?>
    <div class="hero-media"><picture><?php if ($srcset = webp_srcset($image)): ?><source srcset="<?= e($srcset) ?>" sizes="100vw" type="image/webp"><?php endif ?><img src="<?= asset($image) ?>" alt="<?= e($imageAlt ?? '') ?>" fetchpriority="high"></picture></div>
  <?php endif ?>
  <div class="container">
    <?= component('breadcrumb', ['crumbs' => $crumbs ?? []]) ?>
    <div class="row g-4 align-items-center">
    <div class="<?= empty($scene) ? 'col-lg-8' : 'col-lg-7' ?>">
      <?php if (! empty($eyebrow)): ?><span class="eyebrow on-dark"><?= e($eyebrow) ?></span><?php endif ?>
      <h1 class="mb-3"><?= e($title) ?></h1>
      <?php if (! empty($description)): ?><p class="lead mb-0"><?= e($description) ?></p><?php endif ?>
      <?php if (! empty($actions)): ?><div class="d-flex flex-wrap gap-3 mt-4"><?= $actions ?></div><?php endif ?>
    </div>
    <?php if (! empty($scene)): ?><div class="col-lg-5"><?= component('scene', ['scene' => $scene, 'class' => 'hero-scene']) ?></div><?php endif ?>
    </div>
  </div>
</section>
