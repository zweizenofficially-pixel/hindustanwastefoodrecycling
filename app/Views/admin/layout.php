<?php
use App\Libraries\Access;

$nav = [
    ['admin', 'Dashboard', 'dashboard.view'],
    ['admin/leads', 'Enquiries', 'leads.view'],
    ['admin/chats', 'Live chat', 'chat.manage'],
    ['admin/pages', 'Pages', 'cms.edit'],
    ['admin/menus', 'Menus & header', 'cms.edit'],
    ['admin/theme', 'Theme (fonts & colours)', 'settings.manage'],
    ['admin/posts', 'Blog posts', 'blog.edit'],
    ['admin/categories', 'Blog categories', 'blog.edit'],
    ['admin/media', 'Media library', 'media.manage'],
    ['admin/settings', 'Settings', 'settings.manage'],
    ['admin/users', 'Users', 'users.manage'],
    ['admin/roles', 'Roles', 'users.manage'],
    ['admin/activity', 'Activity log', 'activity.view'],
    ['admin/profile', 'My profile', null],
];
$path = trim(uri_string(), '/');
// Menu badges: new enquiries and unread chat messages (the chat badge is refreshed by admin.js).
$badges = [];
if (Access::can('leads.view')) {
    $badges['admin/leads'] = 0;
    foreach (array_keys(\App\Libraries\LeadTypes::LABELS) as $t) {
        $badges['admin/leads'] += \App\Libraries\LeadTypes::model($t)->where('status', 'new')->countAllResults();
    }
}
if (Access::can('chat.manage')) {
    $badges['admin/chats'] = (new \App\Services\ChatService())->unreadForAdmins();
}
?>
<!doctype html>
<html lang="en">
<head><?= view('admin/_head', ['title' => $title]) ?></head>
<body class="admin">
<header class="admin-top">
  <div class="d-flex align-items-center gap-2">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminNav" aria-controls="adminNav" aria-label="Open menu"><?= icon('menu') ?></button>
    <a href="<?= site_url('admin') ?>"><img src="<?= asset('assets/images/brand/logo-header.png') ?>" alt="Admin home" height="40"></a>
  </div>
  <div class="d-flex align-items-center gap-3">
    <a class="small" href="<?= base_url() ?>" target="_blank" rel="noopener">View site</a>
    <span class="small text-muted d-none d-sm-inline"><?= e(session('admin_name')) ?></span>
    <form method="post" action="<?= site_url('admin/logout') ?>" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit">Sign out</button></form>
  </div>
</header>
<div class="admin-wrap">
  <nav class="offcanvas-lg offcanvas-start admin-nav" tabindex="-1" id="adminNav" aria-label="Admin menu">
    <div class="offcanvas-header d-lg-none"><span class="fw-semibold">Menu</span><button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#adminNav" aria-label="Close"></button></div>
    <ul class="nav flex-column p-2">
      <?php foreach ($nav as [$url, $label, $perm]): ?>
        <?php if ($perm === null || Access::can($perm)): ?>
          <?php $active = $url === 'admin' ? $path === 'admin' : ($path === $url || str_starts_with($path, $url . '/')); ?>
          <li class="nav-item"><a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= site_url($url) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if (isset($badges[$url])): ?> <span class="badge rounded-pill text-bg-danger nav-badge<?= $badges[$url] ? '' : ' d-none' ?>"<?= $url === 'admin/chats' ? ' data-chat-badge="' . site_url('admin/chats/unread') . '"' : '' ?> title="<?= $url === 'admin/chats' ? 'Unread chat messages' : 'New enquiries' ?>"><?= (int) $badges[$url] ?></span><?php endif ?></a></li>
        <?php endif ?>
      <?php endforeach ?>
    </ul>
  </nav>
  <main class="admin-main">
    <?php foreach (['error' => 'danger', 'success' => 'success'] as $key => $class): ?>
      <?php if ($msg = session()->getFlashdata($key)): ?><div class="alert alert-<?= $class ?>" role="alert"><?= e($msg) ?></div><?php endif ?>
    <?php endforeach ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?>
      <div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ((array) $errors as $err): ?><li><?= e($err) ?></li><?php endforeach ?></ul></div>
    <?php endif ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
<script src="<?= asset('assets/js/admin.js') ?>" defer></script>
</body>
</html>
