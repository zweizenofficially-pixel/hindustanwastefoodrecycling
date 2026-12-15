<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$wa    = whatsapp_link();
$areas = setting('service_areas', 'Kolkata');
// Home page figures come only from Admin > Settings; nothing is shown until both number and label are filled in.
$stats = [];
for ($i = 1; $i <= 4; $i++) {
    $value = trim((string) setting('home_stat_' . $i . '_value'));
    $label = trim((string) setting('home_stat_' . $i . '_label'));
    if ($label !== '' && preg_match('/^(\d{1,9}(?:\.\d{1,2})?)([+%]?)$/', $value, $m)) {
        $stats[] = ['value' => $value, 'number' => $m[1], 'suffix' => $m[2], 'label' => $label];
    }
}
?>

<section class="hero hero-home">
  <div class="hero-orbs" aria-hidden="true"><span></span><span></span><span></span></div>
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-7 hero-anim">
        <span class="eyebrow on-dark">Food waste collection &amp; recycling · <?= e($areas) ?></span>
        <h1 class="mb-4"><?= e($page['h1'] ?: 'Food Waste Recycling & Collection in Kolkata') ?></h1>
        <p class="lead mb-0"><?= e(($page['content'] ?? '') ?: 'We collect food waste from businesses and institutions, process it scientifically, and turn it into renewable biogas, with the remaining digestate processed for potential use in agriculture.') ?></p>
        <div class="d-flex flex-wrap gap-3 mt-4 pt-1">
          <a class="btn btn-primary" href="<?= site_url('food-waste-collection#request') ?>">Request Collection <?= icon('arrow') ?></a>
          <?php if ($wa): ?><a class="btn btn-light-outline" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="home-hero"><?= icon('whatsapp') ?> WhatsApp Us</a><?php endif ?>
        </div>
        <ul class="hero-points">
          <li><?= icon('check') ?> Scheduled commercial collection</li>
          <li><?= icon('check') ?> Scientific organic processing</li>
          <li><?= icon('check') ?> Renewable biogas</li>
        </ul>
      </div>
      <div class="col-lg-5 d-none d-lg-block">
        <div class="hero-visual-wrap" data-parallax="0.06">
          <div class="hero-visual">
            <?= component('media', ['src' => 'assets/images/photos/home-hero.jpg', 'alt' => 'Anaerobic digestion tanks at a biogas facility', 'icon' => 'flame', 'ratio' => '4x5', 'eager' => true]) ?>
          </div>
          <div class="hero-float-card" aria-hidden="true">
            <span><?= icon('truck') ?> Collect</span><span class="hfc-arrow"></span><span><?= icon('flame') ?> Biogas</span><span class="hfc-arrow"></span><span><?= icon('sprout') ?> Soil</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($stats): ?>
<section class="stats-band" aria-label="Key figures">
  <div class="container">
    <div class="row g-4 justify-content-center" data-reveal-group>
      <?php foreach ($stats as $st): ?>
        <div class="col-6 col-lg-3" data-reveal>
          <div class="stat">
            <span class="stat-value" data-count="<?= e($st['number']) ?>" data-suffix="<?= e($st['suffix']) ?>"><?= e($st['value']) ?></span>
            <span class="stat-label"><?= e($st['label']) ?></span>
          </div>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<section class="section">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'What we do', 'title' => 'From food waste to clean energy and organic agriculture', 'intro' => 'One managed chain, from your kitchen or facility to renewable energy and agricultural inputs.', 'center' => true]) ?>
    <div class="process-flow" data-reveal aria-hidden="true">
      <div class="pf-track"><span class="pf-fill"></span><span class="pf-pulse"></span></div>
      <ol class="pf-nodes">
        <?php foreach ([['truck', 'Collection'], ['recycle', 'Processing'], ['flame', 'Biogas'], ['sprout', 'Digestate']] as $n => [$icon, $label]): ?>
          <li class="pf-node" style="--i: <?= $n ?>"><span class="pf-icon"><?= icon($icon) ?></span><span class="pf-label"><?= e($label) ?></span></li>
        <?php endforeach ?>
      </ol>
    </div>
    <div class="row g-4" data-reveal-group>
      <?php foreach ([
          ['truck', 'Food Waste Collection', 'Scheduled collection of food waste from restaurants, hotels, hospitals, caterers, institutions and food businesses.', 'food-waste-collection'],
          ['recycle', 'Scientific Processing', 'Organic waste is received, checked and prepared for controlled biological treatment instead of landfill.', 'food-waste-to-biogas'],
          ['flame', 'Renewable Biogas', 'Anaerobic digestion breaks down organic matter in sealed digesters to produce biogas, a renewable fuel.', 'food-waste-to-biogas'],
          ['sprout', 'Organic Fertilizer', 'The digestate left after digestion is processed for potential agricultural applications.', 'organic-fertilizer-agriculture'],
      ] as [$icon, $title, $text, $path]): ?>
        <div class="col-md-6 col-xl-3" data-reveal><?= component('service_card', compact('icon', 'title', 'text', 'path')) ?></div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6 order-lg-2" data-reveal>
        <?= component('scene', ['scene' => 'collection']) ?>
      </div>
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'How it works', 'title' => 'A simple process for your team', 'intro' => 'We keep it practical for busy kitchens and facilities.']) ?>
        <div class="d-grid gap-4 steps-line steps-motif" data-reveal-group>
          <?php foreach ([
              ['site', 'Tell us about your site', 'Share your establishment type, location and approximate daily food waste.'],
              ['plan', 'Agree a collection plan', 'We confirm accepted waste types and a collection frequency that suits your operations.'],
              ['segregate', 'Segregate and hand over', 'Your team keeps food waste separate; we collect it on schedule.'],
              ['process', 'Processed, not dumped', 'Collected waste goes to biological processing for biogas and digestate.'],
          ] as $n => [$motif, $title, $text]): ?>
            <div class="step step-motif" data-reveal>
              <span class="motif-wrap"><span class="step-badge"><?= $n + 1 ?></span><?= component('motif', ['motif' => $motif]) ?></span>
              <div><h3 class="h5 mb-1"><?= e($title) ?></h3><p class="mb-0 text-muted-hw"><?= e($text) ?></p></div>
            </div>
          <?php endforeach ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Who we serve', 'title' => 'Built for commercial and institutional food waste', 'intro' => 'If your organisation produces food waste every day, we can help you manage it responsibly.']) ?>
    <div class="row g-4" data-reveal-group>
      <?php foreach ([
          ['Restaurants & cafés', 'Kitchen preparation waste and plate waste from daily service.'],
          ['Hotels & banquets', 'Kitchens, buffets and event catering with variable volumes.'],
          ['Hospitals & institutions', 'Canteens and kitchens at hospitals, colleges, offices and hostels.'],
          ['Caterers & cloud kitchens', 'High-volume production kitchens with regular output.'],
          ['Food processing & retail', 'Organic by-products from food manufacturing and retail.'],
          ['Markets & bulk generators', 'Larger organic waste streams that need a dependable outlet.'],
      ] as [$title, $text]): ?>
        <div class="col-md-6 col-lg-4"><div class="tile" data-reveal><?= icon('check') ?><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div></div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section section-forest section-forest-motion on-dark">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <span class="eyebrow on-dark">Why it matters</span>
        <h2 class="mb-3">Food waste is a resource, not rubbish</h2>
        <p class="mb-4">When food waste is landfilled it decomposes without control. Processed through anaerobic digestion, the same material can produce renewable energy and an organic residue that can be put to further use.</p>
        <?= component('scene', ['scene' => 'cycle']) ?>
      </div>
      <div class="col-lg-7">
        <div class="row g-3" data-reveal-group>
          <?php foreach ([
              ['recycle', 'Diverted from landfill', 'Organic waste goes to a treatment process instead of a dump site.'],
              ['flame', 'Renewable energy', 'Biogas can replace conventional fuels for heat or power.'],
              ['sprout', 'Back to the soil', 'Processed digestate has potential as an organic agricultural input.'],
              ['factory', 'Easier compliance', 'Segregation and documented collection support your waste-management responsibilities.'],
          ] as [$icon, $title, $text]): ?>
            <div class="col-sm-6" data-reveal><div class="tile"><?= icon($icon) ?><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div></div>
          <?php endforeach ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6" data-reveal>
        <?= component('scene', ['scene' => 'network']) ?>
      </div>
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'For industry', 'title' => 'Industrial and commercial partnerships', 'intro' => 'Food processors, hospitality groups and institutions with larger or multi-site volumes can work with us on a structured programme.']) ?>
        <div class="d-grid gap-3 mb-4" data-reveal-group>
          <?php foreach ([['factory', 'Collection planning matched to your production schedule'], ['segregate', 'Guidance on segregation at source'], ['network', 'A single point of contact for your sites']] as [$motif, $text]): ?>
            <div class="d-flex align-items-center gap-3" data-reveal><?= component('motif', ['motif' => $motif, 'small' => true]) ?><span class="fw-semibold"><?= e($text) ?></span></div>
          <?php endforeach ?>
        </div>
        <a class="btn btn-outline-forest" href="<?= site_url('industrial-commercial-partnerships') ?>">Explore partnerships <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</section>

<?= component('cta', ['title' => 'Have food waste every day? Let\'s plan a collection.', 'text' => 'Tell us about your site in ' . $areas . ' and we will share the collection process and details.']) ?>

<?= $this->endSection() ?>
