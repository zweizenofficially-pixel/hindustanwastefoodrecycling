<?php
/** Heading + grid of cards, tiles or process steps. @var array $s @var string $attrs */
$cols  = ['2' => 'col-md-6', '3' => 'col-md-6 col-lg-4', '4' => 'col-md-6 col-xl-3'][$s['columns']] ?? 'col-md-6 col-lg-4';
$nodes = [];
foreach ($s['flow_nodes'] as $line) {
    [$ic, $lb] = array_pad(explode('|', $line, 2), 2, '');
    $nodes[] = $lb === '' ? ['recycle', $ic] : [trim($ic), trim($lb)];
}
?>
<section<?= $attrs ?>>
  <div class="container">
    <?= component('sections/_head', ['s' => $s]) ?>
    <?php if ($nodes): ?>
    <div class="process-flow" data-reveal aria-hidden="true">
      <div class="pf-track"><span class="pf-fill"></span><span class="pf-pulse"></span></div>
      <ol class="pf-nodes">
        <?php foreach ($nodes as $n => [$ic, $lb]): ?>
          <li class="pf-node" style="--i: <?= $n ?>"><span class="pf-icon"><?= icon($ic) ?></span><span class="pf-label"><?= e(tok($lb)) ?></span></li>
        <?php endforeach ?>
      </ol>
    </div>
    <?php endif ?>
    <?php if ($s['style'] === 'flow'): ?>
      <div class="flow">
        <?php foreach ($s['items'] as $it): ?><?= component('sections/_card', ['it' => $it, 'style' => 'flow']) ?><?php endforeach ?>
      </div>
    <?php else: ?>
      <div class="row g-4" data-reveal-group>
        <?php foreach ($s['items'] as $it): ?><div class="<?= $cols ?>"><?= component('sections/_card', ['it' => $it, 'style' => $s['style']]) ?></div><?php endforeach ?>
      </div>
    <?php endif ?>
    <?php if ($s['note'] !== ''): ?><p class="note-box mt-5 mb-0"><?= e(tok($s['note'])) ?></p><?php endif ?>
  </div>
</section>
