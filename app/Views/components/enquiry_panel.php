<?php
/**
 * Enquiry block. Phase 7 places the AJAX form ($form = collection|industrial|contact) here;
 * until then visitors are offered the configured direct channels.
 * @var string $form @var string $title @var string|null $intro
 */
$tel = phone_link(); $wa = whatsapp_link(); $email = setting('email');
?>
<div class="form-panel" data-form="<?= e($form ?? 'contact') ?>">
  <h2 class="h3 mb-2"><?= e($title ?? 'Send us an enquiry') ?></h2>
  <?php if (! empty($intro)): ?><p class="text-muted-hw mb-4"><?= e($intro) ?></p><?php endif ?>
  <div class="d-grid gap-3">
    <?php if ($wa): ?><a class="btn btn-whatsapp" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="enquiry-<?= e($form ?? 'contact') ?>"><?= icon('whatsapp') ?> Message us on WhatsApp</a><?php endif ?>
    <?php if ($tel): ?><a class="btn btn-outline-forest" href="<?= e($tel) ?>" data-track="phone" data-track-location="enquiry-<?= e($form ?? 'contact') ?>"><?= icon('phone') ?> Call <?= e(setting('phone')) ?></a><?php endif ?>
    <?php if ($email): ?><a class="btn btn-outline-forest" href="mailto:<?= e($email) ?>" data-track="email" data-track-location="enquiry-<?= e($form ?? 'contact') ?>"><?= icon('mail') ?> <?= e($email) ?></a><?php endif ?>
  </div>
</div>
