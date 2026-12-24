<?php
/**
 * Full-width photo slider on Bootstrap's carousel (arrows, dots, swipe). app.js adds the timer and the pause button.
 * @var array $s @var array $page
 */
$slides = array_values(array_filter($s['items'], static fn ($i) => $i['title'] !== ''));
if (! $slides) { return; }
$id   = 'slider-' . substr(md5(json_encode($slides)), 0, 6);
$wa   = $s['whatsapp'] === '1' ? whatsapp_link() : '';
$many = count($slides) > 1;
?>
<section<?= \App\Libraries\Sections::attrs($s, 'hero-slider') ?> aria-roledescription="carousel" aria-label="Highlights">
  <div id="<?= $id ?>" class="carousel carousel-fade" data-slider="<?= (int) $s['seconds'] ?>">
    <div class="carousel-inner">
      <?php foreach ($slides as $n => $it): ?>
      <?php $tag = $n === 0 && $page['slug'] === 'home' ? 'h1' : 'h2'; $srcset = webp_srcset($it['image']); ?>
      <div class="carousel-item<?= $n === 0 ? ' active' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= $n + 1 ?> of <?= count($slides) ?>">
        <?php if ($it['image'] !== '' && is_file(FCPATH . $it['image'])): ?>
        <picture class="slide-photo">
          <?php if ($srcset !== ''): ?><source srcset="<?= e($srcset) ?>" sizes="100vw" type="image/webp"><?php endif ?>
          <img src="<?= asset($it['image']) ?>" alt="<?= e($it['image_alt']) ?>" <?= $n === 0 ? 'fetchpriority="high"' : 'loading="lazy" fetchpriority="low" decoding="async"' ?>>
        </picture>
        <?php endif ?>
        <div class="container">
          <div class="slide-body">
            <?php if ($it['eyebrow'] !== ''): ?><span class="eyebrow on-dark"><?= e(tok($it['eyebrow'])) ?></span><?php endif ?>
            <<?= $tag ?> class="slide-title"><?= e(tok($it['title'])) ?></<?= $tag ?>>
            <?php if ($it['text'] !== ''): ?><p class="lead"><?= e(tok($it['text'])) ?></p><?php endif ?>
            <div class="d-flex flex-wrap gap-3">
              <?php foreach ([1, 2] as $b): ?>
                <?php if ($it['btn' . $b . '_label'] !== '' && $it['btn' . $b . '_link'] !== ''): ?><a class="btn <?= $b === 1 ? 'btn-primary' : 'btn-light-outline' ?>" href="<?= e(href($it['btn' . $b . '_link'])) ?>"><?= e(tok($it['btn' . $b . '_label'])) ?><?= $b === 1 ? ' ' . icon('arrow') : '' ?></a><?php endif ?>
              <?php endforeach ?>
              <?php if ($wa): ?><a class="btn btn-whatsapp" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="slider"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach ?>
    </div>
    <?php if ($many): ?>
    <div class="slider-nav">
      <div class="container">
        <button class="slider-arrow slider-prev" type="button" data-bs-target="#<?= $id ?>" data-bs-slide="prev" aria-label="Previous slide"><?= icon('arrow') ?></button>
        <div class="carousel-indicators">
          <?php foreach ($slides as $n => $it): ?><button type="button" data-bs-target="#<?= $id ?>" data-bs-slide-to="<?= $n ?>"<?= $n === 0 ? ' class="active" aria-current="true"' : '' ?> aria-label="Slide <?= $n + 1 ?>: <?= e(tok($it['title'])) ?>"></button><?php endforeach ?>
        </div>
        <button class="slider-arrow slider-next" type="button" data-bs-target="#<?= $id ?>" data-bs-slide="next" aria-label="Next slide"><?= icon('arrow') ?></button>
        <button class="slider-pause d-none" type="button" aria-label="Pause slides" data-slider-pause><span data-on><?= icon('pause') ?></span><span data-off class="d-none"><?= icon('play') ?></span></button>
      </div>
    </div>
    <?php endif ?>
  </div>
</section>
