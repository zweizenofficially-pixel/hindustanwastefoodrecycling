<?php
/**
 * Public layout.
 * @var array $seo ['title', 'description', 'canonical', 'image', 'robots'] (set by the controller)
 */
$seo ??= [];
$company   = setting('company_name', 'Hindustan Waste Food Recycling');
$title     = $seo['title'] ?? $company;
$canonical = $seo['canonical'] ?? current_url();
$ogImage   = base_url($seo['image'] ?? setting('default_og_image', 'assets/images/brand/logo-full.png'));
?>
<!doctype html>
<html lang="en-IN" class="no-js">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-name" content="<?= csrf_token() ?>">
  <meta name="csrf-header" content="<?= csrf_header() ?>">
  <meta name="csrf-hash" content="<?= csrf_hash() ?>">
  <meta name="site-url" content="<?= site_url() ?>">
  <meta name="form-token" content="<?= \App\Libraries\FormGuard::token() ?>">
  <title><?= e($title) ?></title>
  <?php if (! empty($seo['description'])): ?><meta name="description" content="<?= e($seo['description']) ?>"><?php endif ?>
  <meta name="robots" content="<?= e($seo['robots'] ?? 'index, follow') ?>">
  <link rel="canonical" href="<?= e($canonical) ?>">
  <meta property="og:type" content="<?= e($seo['og_type'] ?? 'website') ?>">
  <meta property="og:site_name" content="<?= e($company) ?>">
  <meta property="og:title" content="<?= e($title) ?>">
  <?php if (! empty($seo['description'])): ?><meta property="og:description" content="<?= e($seo['description']) ?>"><?php endif ?>
  <meta property="og:url" content="<?= e($canonical) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="theme-color" content="<?= e(setting('theme_c_primary', '#14532D')) ?>">

  <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('assets/images/brand/icon-32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('assets/images/brand/icon-180.png') ?>">
  <link rel="manifest" href="<?= base_url('site.webmanifest') ?>">

  <link rel="preload" href="<?= base_url('assets/fonts/manrope-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= base_url('assets/fonts/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
  <?php $design ??= []; $fontsUrl = \App\Libraries\Theme::fontsUrl($design); $themeCss = \App\Libraries\Theme::css($design); ?>
  <?php if ($fontsUrl): ?><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="<?= e($fontsUrl) ?>"><?php endif ?>
  <?php if ($themeCss !== ''): ?><style id="theme-css"><?= $themeCss ?></style><?php endif ?>
  <?= $this->include('partials/schema_org') ?>
  <?= $this->include('partials/analytics_head') ?>
  <?= $this->renderSection('head') ?>
</head>
<body>
<?php if (preg_match('/^GTM-[A-Z0-9]{4,12}$/', (string) setting('gtm_id'))): ?>
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e(setting('gtm_id')) ?>" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>
<?php endif ?>
  <a class="skip-link" href="#main">Skip to content</a>
  <?= $this->include('partials/navbar') ?>

  <main id="main">
    <?= $this->renderSection('content') ?>
  </main>

  <?= $this->include('partials/footer') ?>
  <?= $this->include('partials/whatsapp_float') ?>
  <?= $this->include('partials/chat_widget') ?>

  <script src="<?= asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
  <script src="<?= asset('assets/js/app.js') ?>" defer></script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
