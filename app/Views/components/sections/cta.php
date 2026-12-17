<?php /** Call-to-action band. @var array $s */ $wa = $s['whatsapp'] === '1' ? whatsapp_link() : ''; ?>
<section<?= \App\Libraries\Sections::attrs($s, 'section pt-0') ?>>
  <div class="container">
    <div class="cta-band" data-reveal>
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <?php if ($s['eyebrow'] !== ''): ?><span class="eyebrow on-dark"><?= e(tok($s['eyebrow'])) ?></span><?php endif ?>
          <h2 class="mb-2"><?= e(tok($s['title'] ?: 'Ready to recycle your food waste?')) ?></h2>
          <?php if ($s['text'] !== ''): ?><p class="mb-0"><?= e(tok($s['text'])) ?></p><?php endif ?>
        </div>
        <div class="col-lg-5 d-flex flex-wrap gap-3 justify-content-lg-end">
          <?php if ($s['btn_label'] !== '' && $s['btn_link'] !== ''): ?><a class="btn btn-primary" href="<?= e(href($s['btn_link'])) ?>"><?= e(tok($s['btn_label'])) ?> <?= icon('arrow') ?></a><?php endif ?>
          <?php if ($wa): ?><a class="btn btn-light-outline" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="cta"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
        </div>
      </div>
    </div>
  </div>
</section>
