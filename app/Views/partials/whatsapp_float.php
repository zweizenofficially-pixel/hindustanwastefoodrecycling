<?php $wa = whatsapp_link(); if ($wa): ?>
<a class="wa-float" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-track="whatsapp" data-track-location="floating" aria-label="Chat with us on WhatsApp">
  <?= icon('whatsapp') ?><span class="wa-float-label">WhatsApp us</span>
</a>
<?php endif ?>
