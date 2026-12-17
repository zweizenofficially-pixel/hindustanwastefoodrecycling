<?php
use App\Libraries\Access;

// Sidebar groups: [label, [[url, text, permission, icon], ...]]. A group shows only if one of its links is allowed.
$groups = [
    ['', [['admin', 'Dashboard', 'dashboard.view', 'chart']]],
    ['Leads & enquiries', [
        ['admin/leads', 'Enquiries', 'leads.view', 'mail'],
        ['admin/chats', 'Live chat', 'chat.manage', 'chat'],
    ]],
    ['Content', [
        ['admin/pages', 'Pages', 'cms.edit', 'layout'],
        ['admin/menus', 'Menus & header', 'cms.edit', 'list'],
        ['admin/theme', 'Theme (fonts & colours)', 'settings.manage', 'palette'],
        ['admin/posts', 'Blog posts', 'blog.edit', 'book'],
        ['admin/categories', 'Blog categories', 'blog.edit', 'tag'],
        ['admin/media', 'Media library', 'media.manage', 'image'],
    ]],
    ['System', [
        ['admin/settings', 'Settings', 'settings.manage', 'gear'],
        ['admin/users', 'Users', 'users.manage', 'users'],
        ['admin/roles', 'Roles', 'users.manage', 'shield'],
        ['admin/activity', 'Activity log', 'activity.view', 'history'],
    ]],
    ['Security', [
        ['admin/security', 'Security Center', 'security.manage', 'shield'],
        ['admin/security/events', 'Attack log', 'security.manage', 'list'],
        ['admin/security/bans', 'Blocked IPs & rules', 'security.manage', 'shield'],
        ['admin/security/emails', 'Email log', 'security.manage', 'mail'],
    ]],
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
<?php
$crumb = '';
foreach ($groups as [$glabel, $links]) {
    foreach ($links as [$url]) {
        if ($url !== 'admin' && ($path === $url || str_starts_with($path, $url . '/'))) {
            $crumb = $glabel;
        }
    }
}
$alerts   = array_sum($badges);
$name     = (string) session('admin_name');
$initials = strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2)))) ?: 'A';
?>
<div class="admin-shell">
  <nav class="offcanvas-lg offcanvas-start admin-nav" tabindex="-1" id="adminNav" aria-label="Admin menu">
    <div class="admin-brand">
      <a href="<?= site_url('admin') ?>" class="admin-brand-link">
        <span class="admin-brand-mark"><img src="<?= asset('assets/images/brand/icon-48.png') ?>" width="34" height="34" alt=""></span>
        <span class="admin-brand-name">Hindustan<small>Waste Food Recycling</small></span>
      </a>
      <span class="admin-badge">Admin</span>
      <button type="button" class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#adminNav" aria-label="Close menu"></button>
    </div>
    <div class="admin-nav-scroll">
      <?php foreach ($groups as [$glabel, $links]): ?>
        <?php $links = array_filter($links, static fn ($l) => $l[2] === null || Access::can($l[2])); ?>
        <?php if (! $links) { continue; } ?>
        <?php if ($glabel !== ''): ?><div class="admin-nav-group"><?= e($glabel) ?></div><?php endif ?>
        <ul class="nav flex-column">
          <?php foreach ($links as [$url, $label, $perm, $icon]): ?>
            <?php $active = in_array($url, ['admin', 'admin/security'], true) ? $path === $url : ($path === $url || str_starts_with($path, $url . '/')); ?>
            <li class="nav-item"><a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= site_url($url) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= admin_icon($icon) ?><span><?= e($label) ?></span><?php if (isset($badges[$url])): ?> <span class="badge rounded-pill text-bg-danger nav-badge<?= $badges[$url] ? '' : ' d-none' ?>"<?= $url === 'admin/chats' ? ' data-chat-badge="' . site_url('admin/chats/unread') . '"' : '' ?> title="<?= $url === 'admin/chats' ? 'Unread chat messages' : 'New enquiries' ?>"><?= (int) $badges[$url] ?></span><?php endif ?></a></li>
          <?php endforeach ?>
        </ul>
      <?php endforeach ?>
    </div>
    <a class="admin-nav-foot" href="<?= base_url() ?>" target="_blank" rel="noopener"><?= admin_icon('external') ?><span>View website</span></a>
  </nav>
  <div class="admin-body">
    <header class="admin-top">
      <div class="d-flex align-items-center gap-2 min-w-0">
        <button class="admin-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminNav" aria-controls="adminNav" aria-label="Open menu"><?= admin_icon('menu') ?></button>
        <div class="min-w-0">
          <?php if ($crumb !== ''): ?><div class="admin-crumb"><?= e($crumb) ?></div><?php endif ?>
          <div class="admin-top-title text-truncate"><?= e($title ?: 'Admin') ?></div>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <?php if (isset($badges['admin/leads'])): ?>
          <a class="admin-icon-btn position-relative" href="<?= site_url('admin/leads?status=new') ?>" title="New enquiries" aria-label="New enquiries: <?= (int) $badges['admin/leads'] ?>"><?= admin_icon('bell') ?><?php if ($badges['admin/leads']): ?><span class="admin-dot"><?= (int) $badges['admin/leads'] ?></span><?php endif ?></a>
        <?php endif ?>
        <div class="dropdown">
          <button class="admin-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="admin-avatar"><?= e($initials) ?></span>
            <span class="d-none d-sm-block text-start"><span class="admin-user-name"><?= e($name) ?></span><span class="admin-user-role"><?= e(implode(', ', Access::roleNames())) ?></span></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li><a class="dropdown-item" href="<?= site_url('admin/profile') ?>"><?= admin_icon('user') ?> My profile</a></li>
            <li><a class="dropdown-item" href="<?= site_url('admin/profile/2fa') ?>"><?= admin_icon('shield') ?> Two-factor sign-in</a></li>
            <li><a class="dropdown-item" href="<?= base_url() ?>" target="_blank" rel="noopener"><?= admin_icon('external') ?> View website</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><form method="post" action="<?= site_url('admin/logout') ?>" class="m-0"><?= csrf_field() ?><button class="dropdown-item text-danger" type="submit"><?= admin_icon('logout') ?> Sign out</button></form></li>
          </ul>
        </div>
      </div>
    </header>
  <main class="admin-main">
    <?php foreach (['error' => 'danger', 'warning' => 'warning', 'success' => 'success'] as $key => $class): ?>
      <?php if ($msg = session()->getFlashdata($key)): ?><div class="alert alert-<?= $class ?>" role="alert"><?= e($msg) ?></div><?php endif ?>
    <?php endforeach ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?>
      <div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ((array) $errors as $err): ?><li><?= e($err) ?></li><?php endforeach ?></ul></div>
    <?php endif ?>
    <?= $content ?>
  </main>
  </div>
</div>
<script src="<?= asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
<script src="<?= asset('assets/js/admin.js') ?>" defer></script>
</body>
</html>
