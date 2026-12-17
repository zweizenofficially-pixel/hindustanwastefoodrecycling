<?php
/** Social connect: links from Settings > Contact & social. Hidden when none are set. @var array $s @var string $attrs */
$glyphs = [
    'facebook'  => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v7h4v-7h3l1-4h-4V8z"/>',
    'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/>',
    'linkedin'  => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7.5 10v7M7.5 7v.01M11.5 17v-4a2 2 0 0 1 4 0v4M11.5 10v7"/>',
    'youtube'   => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/>',
    'x'         => '<path d="M4 4l16 16M20 4 4 20"/>',
];
$links = [];
foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'x' => 'X'] as $k => $name) {
    if (($url = (string) setting($k . '_url')) !== '') {
        $links[] = ['name' => $name, 'url' => $url, 'svg' => '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $glyphs[$k] . '</svg>', 'track' => 'social'];
    }
}
if (($s['whatsapp'] ?? '1') === '1' && ($wa = whatsapp_link()) !== '') {
    $links[] = ['name' => 'WhatsApp', 'url' => $wa, 'svg' => icon('whatsapp'), 'track' => 'whatsapp'];
}
if (! $links) {
    return;
}
?>
<section<?= $attrs ?>>
  <div class="container">
    <?= component('sections/_head', ['s' => $s]) ?>
    <ul class="social-connect social-<?= e($s['style']) ?> list-unstyled<?= ($s['center'] ?? '1') === '1' ? ' justify-content-center' : '' ?>" data-reveal-group>
      <?php foreach ($links as $l): ?>
        <li data-reveal><a href="<?= e($l['url']) ?>" target="_blank" rel="noopener" data-track="<?= e($l['track']) ?>" data-track-location="social-section" aria-label="<?= e($l['name']) ?>"><span class="icon-wrap"><?= $l['svg'] ?></span><?php if ($s['style'] !== 'icons'): ?><span><?= e($l['name']) ?></span><?php endif ?></a></li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
