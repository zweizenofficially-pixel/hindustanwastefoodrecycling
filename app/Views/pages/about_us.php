<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $areas = setting('service_areas', 'Kolkata'); ?>

<?= component('page_hero', [
    'scene' => 'cycle',
    'eyebrow' => 'About us', 'title' => $page['h1'] ?: 'About Hindustan Waste Food Recycling',
    'description' => ($page['content'] ?? '') ?: 'An environmental services business focused on one problem: making sure food waste from businesses and institutions becomes a resource instead of landfill.',
    'crumbs' => [['About Us', 'about-us']], 'image' => 'assets/images/photos/about-hero.jpg', 'imageAlt' => '',
]) ?>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'Who we are', 'title' => 'Turning a daily waste stream into value']) ?>
        <p>Hindustan Waste Food Recycling works with commercial kitchens, food businesses and institutions in <?= e($areas) ?> to collect their food waste and send it for scientific processing.</p>
        <p>Our model connects three steps that are usually handled separately: dependable collection from the source, biological processing that produces renewable biogas, and processing of the remaining digestate for potential agricultural use.</p>
        <p class="mb-0">The aim is simple: less food waste in landfill, more renewable energy, and organic matter returned to productive use.</p>
      </div>
      <div class="col-lg-6"><?= component('media', ['src' => 'assets/images/photos/about.jpg', 'alt' => 'Commercial kitchen staff separating food waste', 'icon' => 'recycle']) ?></div>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Our approach', 'title' => 'How we work', 'center' => true]) ?>
    <div class="row g-4">
      <?php foreach ([
          ['truck', 'Reliable collection', 'Collection plans built around each client\'s operating hours, volumes and location.'],
          ['recycle', 'Segregation first', 'Clean, separated food waste is the starting point for good processing, so we help teams get it right at source.'],
          ['flame', 'Scientific processing', 'Anaerobic digestion is a proven biological process for converting organic waste into biogas.'],
          ['sprout', 'Circular outcomes', 'Digestate is processed for potential agricultural applications instead of being discarded.'],
      ] as [$icon, $title, $text]): ?>
        <div class="col-md-6 col-xl-3"><?= component('service_card', compact('icon', 'title', 'text')) ?></div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <span class="eyebrow">Our mission</span>
        <h2 class="mb-3">Make responsible food waste management the easy choice</h2>
        <p class="mb-0">For a busy restaurant, hotel or hospital, food waste is a daily operational task. We want handing it over for recycling to be as straightforward as any other service, and for the result to be renewable energy and useful organic material.</p>
      </div>
      <div class="col-lg-6">
        <span class="eyebrow">Where we work</span>
        <h2 class="mb-3">Serving <?= e($areas) ?></h2>
        <p>We currently serve businesses and institutions in <?= e($areas) ?>. If you are outside this area, contact us and we will tell you honestly whether we can help.</p>
        <a class="link-arrow" href="<?= site_url('contact-us') ?>">Contact us <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</section>

<?= component('cta', ['title' => 'Work with us', 'text' => 'Talk to us about collecting your food waste or about a partnership for larger volumes.']) ?>

<?= $this->endSection() ?>
