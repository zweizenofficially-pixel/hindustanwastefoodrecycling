<?php
/** Testimonials: only items with a quote and a name are shown; hidden when there are none. @var array $s @var string $attrs */
$items = array_values(array_filter($s['items'], static fn ($it) => trim($it['quote'] ?? '') !== '' && trim($it['name'] ?? '') !== ''));
if (! $items) {
    return;
}
?>
<section<?= $attrs ?>>
  <div class="container">
    <?= component('sections/_head', ['s' => $s]) ?>
    <div class="row g-4 justify-content-center" data-reveal-group>
      <?php foreach ($items as $it): ?>
        <div class="col-md-6 col-lg-4" data-reveal>
          <figure class="testimonial h-100 mb-0">
            <blockquote class="mb-3"><p class="mb-0"><?= nl2br(e(tok($it['quote']))) ?></p></blockquote>
            <figcaption class="d-flex align-items-center gap-3">
              <?php if ($it['photo'] !== ''): ?><img class="testimonial-photo" src="<?= asset($it['photo']) ?>" alt="" width="48" height="48" loading="lazy"><?php endif ?>
              <span><strong><?= e($it['name']) ?></strong><?php $who = trim(implode(', ', array_filter([$it['role'], $it['organization']]))); ?><?php if ($who !== ''): ?><br><span class="small text-muted-hw"><?= e($who) ?></span><?php endif ?></span>
            </figcaption>
          </figure>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>
