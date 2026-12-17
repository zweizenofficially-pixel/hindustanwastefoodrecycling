<?php
/** FAQ accordion with FAQPage structured data. @var array $s @var string $attrs */
$id = 'faq-' . substr(md5($s['title'] . count($s['items'])), 0, 6);
$qa = array_values(array_filter($s['items'], static fn ($i) => $i['q'] !== '' && $i['a'] !== ''));
if (! $qa) { return; }
?>
<section<?= $attrs ?>>
  <div class="container">
    <?= component('sections/_head', ['s' => $s + ['center' => '1']]) ?>
    <div class="accordion faq-list mx-auto" id="<?= $id ?>">
      <?php foreach ($qa as $n => $it): ?>
        <div class="accordion-item">
          <h3 class="accordion-header"><button class="accordion-button<?= $n ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $id . '-' . $n ?>" aria-expanded="<?= $n ? 'false' : 'true' ?>" aria-controls="<?= $id . '-' . $n ?>"><?= e(tok($it['q'])) ?></button></h3>
          <div id="<?= $id . '-' . $n ?>" class="accordion-collapse collapse<?= $n ? '' : ' show' ?>" data-bs-parent="#<?= $id ?>"><div class="accordion-body"><?= nl2br(e(tok($it['a']))) ?></div></div>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?= json_ld(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($i) => ['@type' => 'Question', 'name' => tok($i['q']), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => tok($i['a'])]], $qa)]) ?>
