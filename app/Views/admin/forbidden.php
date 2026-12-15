<!doctype html>
<html lang="en">
<head><?= view('admin/_head', ['title' => 'Access denied']) ?></head>
<body class="section-natural">
<main class="container py-5" style="max-width: 560px">
  <h1 class="h4">Access denied</h1>
  <p>Your account does not have permission to open this section. Ask a Super Admin if you need access.</p>
  <p><a href="<?= site_url('admin') ?>">Back to admin</a></p>
</main>
</body>
</html>
