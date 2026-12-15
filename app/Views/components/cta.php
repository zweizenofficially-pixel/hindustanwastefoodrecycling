<?php
/** @var string $title @var string|null $text @var string|null $primaryLabel @var string|null $primaryPath */
$wa = whatsapp_link();
?>
<section class="section pt-0">
  <div class="container">
    <div class="cta-band" data-reveal>
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <span class="eyebrow on-dark">Get started</span>
          <h2 class="mb-2"><?= e($title ?? 'Ready to recycle your food waste?') ?></h2>
          <?php if (! empty($text)): ?><p class="mb-0"><?= e($text) ?></p><?php endif ?>
        </div>
        <div class="col-lg-5 d-flex flex-wrap gap-3 justify-content-lg-end">
          <a class="btn btn-primary" href="<?= site_url($primaryPath ?? 'food-waste-collection#request') ?>"><?= e($primaryLabel ?? 'Request Collection') ?> <?= icon('arrow') ?></a>
          <?php if ($wa): ?><a class="btn btn-light-outline" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="cta"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
        </div>
      </div>
    </div>
  </div>
</section>
