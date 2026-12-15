<?php
$current = trim(uri_string(), '/');
$phone   = setting('phone');
$tel     = phone_link();
$wa      = whatsapp_link();
$areas   = setting('service_areas');
?>
<div class="topbar d-none d-md-block">
  <div class="container d-flex justify-content-between align-items-center py-2 gap-3">
    <span><?= $areas ? 'Commercial food waste collection in ' . e($areas) : 'Commercial food waste collection' ?></span>
    <span class="d-flex gap-4">
      <?php if ($tel): ?><a href="<?= e($tel) ?>" data-track="phone" data-track-location="topbar"><?= icon('phone') ?> <?= e($phone) ?></a><?php endif ?>
      <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="topbar"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
    </span>
  </div>
</div>
<header class="site-header">
  <nav class="navbar navbar-expand-xl" aria-label="Main">
    <div class="container">
      <a class="navbar-brand me-xl-4 py-0" href="<?= site_url('/') ?>">
        <picture>
          <source srcset="<?= asset('assets/images/brand/logo-header.webp') ?>" type="image/webp">
          <img class="brand-logo" src="<?= asset('assets/images/brand/logo-header.png') ?>" width="600" height="267" alt="<?= e(setting('company_name', 'Hindustan Waste Food Recycling')) ?> home">
        </picture>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#siteMenu" aria-controls="siteMenu" aria-label="Open menu"><?= icon('menu') ?></button>

      <div class="collapse navbar-collapse">
        <ul class="navbar-nav site-nav mx-auto gap-1">
          <?php foreach (nav_items() as [$label, $path]): ?>
            <li class="nav-item"><a class="nav-link<?= $current === $path ? ' active' : '' ?>" href="<?= site_url($path) ?>"<?= $current === $path ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
          <?php endforeach ?>
        </ul>
        <a class="btn btn-primary btn-sm" href="<?= site_url('food-waste-collection#request') ?>">Request Collection</a>
      </div>
    </div>
  </nav>
</header>

<div class="offcanvas offcanvas-end site-offcanvas" tabindex="-1" id="siteMenu" aria-labelledby="siteMenuLabel">
  <div class="offcanvas-header border-bottom">
    <span class="h5 mb-0" id="siteMenuLabel">Menu</span>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column">
    <nav aria-label="Mobile">
      <a class="nav-link<?= $current === '' ? ' active' : '' ?>" href="<?= site_url('/') ?>">Home</a>
      <?php foreach (nav_items() as [$label, $path]): ?>
        <a class="nav-link<?= $current === $path ? ' active' : '' ?>" href="<?= site_url($path) ?>"<?= $current === $path ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach ?>
    </nav>
    <div class="mt-auto pt-4 d-grid gap-2">
      <a class="btn btn-primary" href="<?= site_url('food-waste-collection#request') ?>">Request Collection</a>
      <?php if ($tel): ?><a class="btn btn-outline-forest" href="<?= e($tel) ?>" data-track="phone" data-track-location="menu"><?= icon('phone') ?> Call <?= e($phone) ?></a><?php endif ?>
    </div>
  </div>
</div>
