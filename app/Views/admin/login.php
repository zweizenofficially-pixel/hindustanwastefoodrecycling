<!doctype html>
<html lang="en">
<head><?= view('admin/_head', ['title' => 'Sign in']) ?></head>
<body class="section-natural">
<main class="container py-5" style="max-width: 420px">
  <div class="text-center mb-4">
    <img src="<?= asset('assets/images/brand/logo-header.png') ?>" alt="<?= e(setting('company_name', 'Hindustan Waste Food Recycling')) ?>" height="60">
  </div>
  <div class="card shadow-sm border-0">
    <div class="card-body p-4">
      <h1 class="h4 mb-3">Admin sign in</h1>
      <?php foreach (['error' => 'danger', 'success' => 'success'] as $key => $class): ?>
        <?php if ($msg = session()->getFlashdata($key)): ?><div class="alert alert-<?= $class ?> py-2" role="alert"><?= e($msg) ?></div><?php endif ?>
      <?php endforeach ?>
      <form method="post" action="<?= site_url('admin/login') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="email">Email</label>
          <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Sign in</button>
      </form>
    </div>
  </div>
</main>
</body>
</html>
