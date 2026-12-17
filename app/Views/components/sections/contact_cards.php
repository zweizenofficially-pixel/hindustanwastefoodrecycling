<?php
/** Contact channels from Settings. @var array $s @var string $attrs */
$phone = setting('phone'); $email = setting('email'); $wa = whatsapp_link(); $address = setting('address'); $areas = setting('service_areas');
?>
<section<?= $attrs ?>>
  <div class="container">
    <div class="row g-4">
      <?php if ($phone): ?>
        <div class="col-md-6 col-lg-3"><div class="contact-card"><span class="icon-wrap"><?= icon('phone') ?></span><div><h2 class="h6 mb-1">Phone</h2><a href="<?= e(phone_link()) ?>" data-track="phone" data-track-location="contact-page"><?= e($phone) ?></a></div></div></div>
      <?php endif ?>
      <?php if ($wa): ?>
        <div class="col-md-6 col-lg-3"><div class="contact-card"><span class="icon-wrap"><?= icon('whatsapp') ?></span><div><h2 class="h6 mb-1">WhatsApp</h2><a href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="contact-page">Chat with us</a></div></div></div>
      <?php endif ?>
      <?php if ($email): ?>
        <div class="col-md-6 col-lg-3"><div class="contact-card"><span class="icon-wrap"><?= icon('mail') ?></span><div><h2 class="h6 mb-1">Email</h2><a href="mailto:<?= e($email) ?>" data-track="email" data-track-location="contact-page"><?= e($email) ?></a></div></div></div>
      <?php endif ?>
      <?php if ($address || $areas): ?>
        <div class="col-md-6 col-lg-3"><div class="contact-card"><span class="icon-wrap"><?= icon('pin') ?></span><div><h2 class="h6 mb-1"><?= $address ? 'Address' : 'Service area' ?></h2><span><?= $address ? nl2br(e($address)) : e($areas) ?></span></div></div></div>
      <?php endif ?>
    </div>
  </div>
</section>
