<!doctype html>
<html lang="en">
<head><?= view('admin/_head', ['title' => $title]) ?></head>
<body class="section-natural">
<header class="bg-white border-bottom">
  <div class="container d-flex align-items-center justify-content-between py-2">
    <a href="<?= site_url('admin') ?>"><img src="<?= asset('assets/images/brand/logo-header.png') ?>" alt="Admin home" height="44"></a>
    <div class="d-flex align-items-center gap-3">
      <span class="small text-muted"><?= e(session('admin_name')) ?></span>
      <form method="post" action="<?= site_url('admin/logout') ?>" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit">Sign out</button></form>
    </div>
  </div>
</header>
<main class="container py-4">
  <?php foreach (['error' => 'danger', 'success' => 'success'] as $key => $class): ?>
    <?php if ($msg = session()->getFlashdata($key)): ?><div class="alert alert-<?= $class ?>" role="alert"><?= e($msg) ?></div><?php endif ?>
  <?php endforeach ?>
  <?= $content ?>
</main>
</body>
</html>
