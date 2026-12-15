<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $areas = setting('service_areas', 'Kolkata'); ?>

<?= component('page_hero', [
    'scene' => 'collection',
    'eyebrow' => 'Food waste collection', 'title' => $page['h1'] ?: 'Commercial Food Waste Collection in Kolkata',
    'description' => ($page['content'] ?? '') ?: 'Scheduled food waste collection for restaurants, hotels, hospitals, caterers and institutions in ' . $areas . ', with the waste sent for biogas and organic processing.',
    'crumbs' => [['Food Waste Collection', 'food-waste-collection']], 'image' => 'assets/images/photos/collection-hero.jpg',
    'actions' => '<a class="btn btn-primary" href="#request">Request Collection ' . icon('arrow') . '</a>',
]) ?>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'The service', 'title' => 'Collection that fits your operations']) ?>
        <p>We collect segregated food waste directly from your premises on an agreed schedule. Instead of mixing with general waste and ending up in landfill, it goes for biological processing.</p>
        <ul class="check-list mt-4">
          <li>Collection frequency planned around your volumes and hours</li>
          <li>Guidance for your staff on separating food waste at source</li>
          <li>Suitable for single sites and organisations with several locations</li>
          <li>One contact for scheduling and queries</li>
        </ul>
      </div>
      <div class="col-lg-6"><?= component('media', ['src' => 'assets/images/photos/kitchen.jpg', 'alt' => 'Busy commercial kitchen during food preparation', 'icon' => 'truck']) ?></div>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Who it is for', 'title' => 'Establishments we collect from', 'center' => true]) ?>
    <div class="row g-4">
      <?php foreach ([
          ['Restaurants, cafés & QSRs', 'Preparation waste and plate waste.'], ['Hotels & banquet halls', 'Kitchens, buffets and events.'],
          ['Hospitals & healthcare', 'Patient and staff kitchens and canteens (food waste only).'], ['Colleges, hostels & offices', 'Canteens and mess halls.'],
          ['Caterers & cloud kitchens', 'High-volume production kitchens.'], ['Food businesses & markets', 'Food processing and retail organic waste.'],
      ] as [$title, $text]): ?>
        <div class="col-md-6 col-lg-4"><div class="tile" data-reveal><?= icon('check') ?><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div></div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Process', 'title' => 'How collection works']) ?>
    <div class="flow">
      <div class="flow-item" data-reveal><h3>Enquiry</h3><p>Tell us your establishment type, address and approximate daily quantity.</p></div>
      <div class="flow-item" data-reveal><h3>Site assessment</h3><p>We confirm the waste types we can accept and the right collection frequency.</p></div>
      <div class="flow-item" data-reveal><h3>Segregation</h3><p>Your team keeps food waste separate from plastics, glass and other waste.</p></div>
      <div class="flow-item" data-reveal><h3>Scheduled pickup</h3><p>We collect on the agreed schedule and send the waste for processing.</p></div>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'What we collect', 'title' => 'Food waste we handle']) ?>
        <ul class="check-list">
          <li>Cooked food and plate waste</li>
          <li>Raw kitchen and vegetable preparation waste</li>
          <li>Fruit and vegetable waste</li>
          <li>Other organic food waste, subject to confirmation</li>
        </ul>
        <p class="note-box mt-4 mb-0">Accepted waste types and any minimum quantity are confirmed for each site during the assessment. Non-food items such as plastic, packaging, glass, metal and hazardous or medical waste must be kept out of food waste bins.</p>
      </div>
      <div class="col-lg-6" id="request">
        <?= component('enquiry_panel', ['form' => 'collection', 'title' => 'Request a collection', 'intro' => 'Share your establishment type, location and approximate daily quantity, and we will explain the collection process and details.']) ?>
      </div>
    </div>
  </div>
</section>

<?= component('cta', ['title' => 'Larger volumes or several sites?', 'text' => 'See how industrial and commercial partnerships work.', 'primaryLabel' => 'Partnerships', 'primaryPath' => 'industrial-commercial-partnerships']) ?>

<?= $this->endSection() ?>
