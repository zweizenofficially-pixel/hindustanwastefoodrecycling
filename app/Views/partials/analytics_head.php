<?php
/**
 * Google Tag Manager or GA4, from Settings → Analytics. Nothing loads until an ID is entered.
 * With GTM set, GA4 is configured inside GTM (dataLayer events: form_submit, generate_lead,
 * collection_enquiry, industrial_enquiry, contact_enquiry, whatsapp_click, phone_click, email_click).
 * With only GA4 set, app.js forwards the same events to gtag().
 */
$gtm = (string) setting('gtm_id'); $ga4 = (string) setting('ga4_id');
$gtm = preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm) ? $gtm : '';
$ga4 = preg_match('/^G-[A-Z0-9]{4,20}$/', $ga4) ? $ga4 : '';
?>
<?php if ($gtm): ?>
  <script nonce="<?= \App\Filters\SecurityHeaders::nonce() ?>">window.hwfrAnalytics='gtm';(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= $gtm ?>');</script>
<?php elseif ($ga4): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= $ga4 ?>"></script>
  <script nonce="<?= \App\Filters\SecurityHeaders::nonce() ?>">window.hwfrAnalytics='ga4';window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= $ga4 ?>');</script>
<?php endif ?>
