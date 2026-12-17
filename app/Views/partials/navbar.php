<?php
$current = trim(uri_string(), '/');
$phone   = setting('phone');
$tel     = phone_link();
$wa      = whatsapp_link();
$areas   = setting('service_areas');
$menus   = \App\Libraries\Menus::class;
$cta     = [$menus::get('header_cta_label'), $menus::get('header_cta_link')];
$logo    = $menus::get('header_logo');
$logoH   = (int) $menus::get('header_logo_height');
$link    = static function (string $label, string $path, bool $newTab, string $class) use ($current): string {
    $active = trim($path, '/') === $current && ! str_contains($path, '#');
    return '<a class="' . $class . ($active ? ' active' : '') . '" href="' . e(href($path === '/' ? '' : $path) ?: site_url('/')) . '"' . ($active ? ' aria-current="page"' : '') . ($newTab ? ' target="_blank" rel="noopener"' : '') . '>' . e($label) . '</a>';
};
?>
<?php if ($menus::get('topbar_show') !== '0'): ?>
<div class="topbar d-none d-md-block">
  <div class="container d-flex justify-content-between align-items-center py-2 gap-3">
    <span><?= e(tok($menus::get('topbar_text'))) ?></span>
    <span class="d-flex gap-4">
      <?php if ($tel): ?><a href="<?= e($tel) ?>" data-track="phone" data-track-location="topbar"><?= icon('phone') ?> <?= e($phone) ?></a><?php endif ?>
      <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="topbar"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
    </span>
  </div>
</div>
<?php endif ?>
<header class="site-header">
  <nav class="navbar navbar-expand-xl" aria-label="Main">
    <div class="container">
      <a class="navbar-brand me-xl-4 py-0" href="<?= site_url('/') ?>">
        <?php if ($logo !== '' && is_file(FCPATH . $logo)): ?>
          <img class="brand-logo" src="<?= asset($logo) ?>" alt="<?= e(setting('company_name', 'Hindustan Waste Food Recycling')) ?> home"<?= $logoH ? ' style="height:' . $logoH . 'px;width:auto"' : '' ?>>
        <?php else: ?>
        <picture>
          <source srcset="<?= asset('assets/images/brand/logo-header.webp') ?>" type="image/webp">
          <img class="brand-logo" src="<?= asset('assets/images/brand/logo-header.png') ?>" width="600" height="267" alt="<?= e(setting('company_name', 'Hindustan Waste Food Recycling')) ?> home"<?= $logoH ? ' style="height:' . $logoH . 'px;width:auto"' : '' ?>>
        </picture>
        <?php endif ?>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#siteMenu" aria-controls="siteMenu" aria-label="Open menu"><?= icon('menu') ?></button>

      <div class="collapse navbar-collapse">
        <ul class="navbar-nav site-nav mx-auto gap-1">
          <?php foreach (nav_items() as [$label, $path, $newTab]): ?>
            <li class="nav-item"><?= $link($label, $path, $newTab, 'nav-link') ?></li>
          <?php endforeach ?>
        </ul>
        <?php if ($cta[0] !== '' && $cta[1] !== ''): ?><a class="btn btn-primary btn-sm" href="<?= e(href($cta[1])) ?>"><?= e($cta[0]) ?></a><?php endif ?>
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
      <?php $items = nav_items(); ?>
      <?php if (! array_filter($items, static fn ($i) => in_array($i[1], ['', '/'], true))): ?><?= $link('Home', '/', false, 'nav-link') ?><?php endif ?>
      <?php foreach ($items as [$label, $path, $newTab]): ?><?= $link($label, $path, $newTab, 'nav-link') ?><?php endforeach ?>
    </nav>
    <div class="mt-auto pt-4 d-grid gap-2">
      <?php if ($cta[0] !== '' && $cta[1] !== ''): ?><a class="btn btn-primary" href="<?= e(href($cta[1])) ?>"><?= e($cta[0]) ?></a><?php endif ?>
      <?php if ($tel): ?><a class="btn btn-outline-forest" href="<?= e($tel) ?>" data-track="phone" data-track-location="menu"><?= icon('phone') ?> Call <?= e($phone) ?></a><?php endif ?>
    </div>
  </div>
</div>
