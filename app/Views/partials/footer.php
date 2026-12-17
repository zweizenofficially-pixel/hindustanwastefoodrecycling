<?php
$company = setting('company_name', 'Hindustan Waste Food Recycling');
$phone   = setting('phone');
$email   = setting('email');
$address = setting('address');
$wa      = whatsapp_link();
$social  = array_filter([
    'Facebook' => setting('facebook_url'), 'Instagram' => setting('instagram_url'),
    'LinkedIn' => setting('linkedin_url'), 'YouTube' => setting('youtube_url'), 'X' => setting('x_url'),
]);
?>
<footer class="site-footer pt-5">
  <div class="container pt-lg-4">
    <div class="row g-5">
      <div class="col-lg-4">
        <a class="footer-logo" href="<?= site_url('/') ?>">
          <?php $logo = \App\Libraries\Menus::get('header_logo'); ?>
          <?php if ($logo !== '' && is_file(FCPATH . $logo)): ?>
            <img src="<?= asset($logo) ?>" alt="<?= e($company) ?>" loading="lazy">
          <?php else: ?>
          <picture>
            <source srcset="<?= asset('assets/images/brand/logo-header.webp') ?>" type="image/webp">
            <img src="<?= asset('assets/images/brand/logo-header.png') ?>" width="600" height="267" alt="<?= e($company) ?>" loading="lazy">
          </picture>
          <?php endif ?>
        </a>
        <p class="mt-3 mb-0"><?= e(setting('tagline', '')) ?></p>
        <?php if ($social): ?>
          <ul class="list-inline mt-3 mb-0">
            <?php foreach ($social as $name => $url): ?><li class="list-inline-item"><a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($name) ?></a></li><?php endforeach ?>
          </ul>
        <?php endif ?>
      </div>
      <?php foreach ([1, 2] as $n): ?>
        <?php $links = nav_items('menu_footer_' . $n); $head = \App\Libraries\Menus::get('footer_col' . $n . '_title'); ?>
        <?php if (! $links && $head === '') { continue; } ?>
      <div class="col-6 col-lg-2">
        <?php if ($head !== ''): ?><h2><?= e($head) ?></h2><?php endif ?>
        <ul class="list-unstyled footer-links mb-0">
          <?php foreach ($links as [$label, $path, $newTab]): ?><li><a href="<?= e(href($path === '/' ? '' : $path) ?: site_url('/')) ?>"<?= $newTab ? ' target="_blank" rel="noopener"' : '' ?>><?= e($label) ?></a></li><?php endforeach ?>
        </ul>
      </div>
      <?php endforeach ?>
      <div class="col-lg-4">
        <h2>Contact</h2>
        <ul class="list-unstyled footer-contact mb-0">
          <?php if ($phone): ?><li><?= icon('phone') ?><a href="<?= e(phone_link()) ?>" data-track="phone" data-track-location="footer"><?= e($phone) ?></a></li><?php endif ?>
          <?php if ($wa): ?><li><?= icon('whatsapp') ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="footer">Chat on WhatsApp</a></li><?php endif ?>
          <?php if ($email): ?><li><?= icon('mail') ?><a href="mailto:<?= e($email) ?>" data-track="email" data-track-location="footer"><?= e($email) ?></a></li><?php endif ?>
          <?php if ($address): ?><li><?= icon('pin') ?><span><?= nl2br(e($address)) ?></span></li><?php endif ?>
          <?php if (setting('service_areas')): ?><li><?= icon('truck') ?><span>Serving <?= e(setting('service_areas')) ?></span></li><?php endif ?>
        </ul>
      </div>
    </div>
    <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2 mt-5 py-4">
      <span>&copy; <?= date('Y') ?> <?= e(setting('legal_name', $company)) ?>. All rights reserved.</span>
      <span><?= e(tok(\App\Libraries\Menus::get('footer_bottom_text'))) ?></span>
    </div>
  </div>
</footer>
