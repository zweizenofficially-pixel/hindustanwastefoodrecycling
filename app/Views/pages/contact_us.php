<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $phone = setting('phone'); $email = setting('email'); $wa = whatsapp_link(); $address = setting('address'); $areas = setting('service_areas'); ?>

<?= component('page_hero', [
    'eyebrow' => 'Contact', 'title' => $page['h1'] ?: 'Contact Us',
    'description' => ($page['content'] ?? '') ?: 'Questions about food waste collection, partnerships or organic inputs? Reach us on any of the channels below.',
    'crumbs' => [['Contact Us', 'contact-us']],
]) ?>

<section class="section">
  <div class="container">
    <div class="row g-4 mb-5">
      <?php if ($phone): ?>
        <div class="col-md-6 col-lg-3"><div class="contact-card"><span class="icon-wrap"><?= icon('phone') ?></span><div><h2 class="h6 mb-1">Phone</h2><a href="<?= e(phone_link()) ?>" data-track="phone" data-track-location="contact-page"><?= e($phone) ?></a></div></div></div>
      <?php endif ?>
      <?php if ($wa): ?>
        <div class="col-md-6 col-lg-3"><div class="contact-card"><span class="icon-wrap"><?= icon('whatsapp') ?></span><div><h2 class="h6 mb-1">WhatsApp</h2><a href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="contact-page">Chat with us</a></div></div></div>
      <?php endif ?>
      <?php if ($email): ?>
        <div class="col-md-6 col-lg-3"><div class="contact-card"><span class="icon-wrap"><?= icon('mail') ?></span><div><h2 class="h6 mb-1">Email</h2><a href="mailto:<?= e($email) ?>" data-track="email" data-track-location="contact-page"><?= e($email) ?></a></div></div></div>
      <?php endif ?>
      <div class="col-md-6 col-lg-3"><div class="contact-card"><span class="icon-wrap"><?= icon('pin') ?></span><div><h2 class="h6 mb-1"><?= $address ? 'Address' : 'Service area' ?></h2><span><?= $address ? nl2br(e($address)) : e($areas ?: '') ?></span></div></div></div>
    </div>

    <div class="row g-5">
      <div class="col-lg-5">
        <?= component('section_heading', ['eyebrow' => 'How can we help?', 'title' => 'Choose the right enquiry']) ?>
        <div class="d-grid gap-3">
          <a class="tile text-decoration-none" href="<?= site_url('food-waste-collection#request') ?>"><?= icon('truck') ?><h3>Food waste collection</h3><p>For restaurants, hotels, hospitals, caterers and institutions.</p></a>
          <a class="tile text-decoration-none" href="<?= site_url('industrial-commercial-partnerships#partner') ?>"><?= icon('factory') ?><h3>Industrial partnership</h3><p>For food processors and large or multi-site generators.</p></a>
        </div>
      </div>
      <div class="col-lg-7">
        <?= component('enquiry_panel', ['form' => 'contact', 'title' => 'General enquiry', 'intro' => 'For anything else, including organic inputs, media or general questions.']) ?>
      </div>
    </div>
  </div>
</section>

<?= $this->endSection() ?>
