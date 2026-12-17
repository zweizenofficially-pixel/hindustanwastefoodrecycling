<?php
/** Key figures. Only items with a number and label are shown. @var array $s @var string $attrs */
$stats = [];
foreach ($s['items'] as $it) {
    if (($it['label'] ?? '') !== '' && preg_match('/^(\d{1,9}(?:\.\d{1,2})?)([+%]?)$/', trim($it['value'] ?? ''), $m)) {
        $stats[] = ['value' => trim($it['value']), 'number' => $m[1], 'suffix' => $m[2], 'label' => $it['label']];
    }
}
if (! $stats) {
    return;
}
?>
<section<?= \App\Libraries\Sections::attrs($s, 'stats-band') ?> aria-label="Key figures">
  <div class="container">
    <div class="row g-4 justify-content-center" data-reveal-group>
      <?php foreach ($stats as $st): ?>
        <div class="col-6 col-lg-3" data-reveal>
          <div class="stat">
            <span class="stat-value" data-count="<?= e($st['number']) ?>" data-suffix="<?= e($st['suffix']) ?>"><?= e($st['value']) ?></span>
            <span class="stat-label"><?= e(tok($st['label'])) ?></span>
          </div>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>
