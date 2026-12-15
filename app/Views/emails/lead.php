<?php /** @var string $label @var string $reference @var array $rows label => value @var string $url */ ?>
<!DOCTYPE html>
<html lang="en"><body style="margin:0;padding:24px;background:#F3F7F1;font-family:Arial,Helvetica,sans-serif;color:#202B28">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:8px">
  <tr><td style="background:#14532D;color:#ffffff;padding:20px 24px;border-radius:8px 8px 0 0">
    <div style="font-size:13px;opacity:.85"><?= esc(setting('company_name')) ?></div>
    <div style="font-size:20px;font-weight:bold;margin-top:4px">New enquiry: <?= esc($label) ?></div>
    <div style="font-size:14px;margin-top:4px">Reference <?= esc($reference) ?></div>
  </td></tr>
  <tr><td style="padding:16px 24px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">
      <?php foreach ($rows as $k => $v): ?>
        <tr><td style="padding:8px 12px 8px 0;color:#5b6b66;vertical-align:top;width:38%;border-bottom:1px solid #e5ebe3"><?= esc($k) ?></td>
            <td style="padding:8px 0;vertical-align:top;border-bottom:1px solid #e5ebe3"><?= nl2br(esc($v)) ?></td></tr>
      <?php endforeach ?>
    </table>
    <p style="margin:24px 0 8px"><a href="<?= esc($url) ?>" style="background:#22A447;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;display:inline-block">Open in admin</a></p>
    <p style="font-size:12px;color:#5b6b66">Sent automatically by the website. Reply to this email to answer the customer if they gave an email address.</p>
  </td></tr>
</table>
</body></html>
