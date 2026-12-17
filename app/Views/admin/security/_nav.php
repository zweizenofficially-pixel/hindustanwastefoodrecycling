<?php $here = uri_string(); ?>
<ul class="nav nav-pills sec-tabs mb-3 small">
  <?php foreach (['admin/security' => 'Overview', 'admin/security/events' => 'Attack log', 'admin/security/bans' => 'Blocked IPs & rules', 'admin/security/emails' => 'Email log', 'admin/settings/security' => 'Security settings'] as $u => $l): ?>
    <li class="nav-item"><a class="nav-link<?= $here === $u || ($u !== 'admin/security' && str_starts_with($here, $u)) ? ' active' : '' ?>" href="<?= site_url($u) ?>"><?= e($l) ?></a></li>
  <?php endforeach ?>
</ul>
