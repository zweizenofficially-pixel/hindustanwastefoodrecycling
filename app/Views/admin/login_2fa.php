<!doctype html>
<html lang="en">
<head><?= view('admin/_head', ['title' => 'Two-factor sign-in']) ?></head>
<body class="section-natural">
<main class="container py-5" style="max-width: 420px">
  <div class="text-center mb-4">
    <img src="<?= asset('assets/images/brand/logo-header.png') ?>" alt="<?= e(setting('company_name', 'Hindustan Waste Food Recycling')) ?>" height="60">
  </div>
  <div class="card shadow-sm border-0">
    <div class="card-body p-4">
      <h1 class="h4 mb-2">Two-factor sign-in</h1>
      <p class="text-muted small">Enter the 6-digit code from your authenticator app. Lost your phone? Enter one of your recovery codes instead.</p>
      <?php if ($msg = session()->getFlashdata('error')): ?><div class="alert alert-danger py-2" role="alert"><?= e($msg) ?></div><?php endif ?>
      <form method="post" action="<?= site_url('admin/login/2fa') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="code">Authentication code</label>
          <input class="form-control form-control-lg text-center" style="letter-spacing:.3em" type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="16" placeholder="123456" required autofocus>
          <div class="form-text">Recovery codes look like ABCD-EFGH-IJKL.</div>
        </div>
        <button class="btn btn-primary w-100" type="submit">Verify and sign in</button>
      </form>
      <p class="small mt-3 mb-0"><a href="<?= site_url('admin/login') ?>">Back to sign in</a></p>
    </div>
  </div>
</main>
</body>
</html>
