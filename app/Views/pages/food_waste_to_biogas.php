<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= component('page_hero', [
    'scene' => 'biogas',
    'eyebrow' => 'Food waste to biogas', 'title' => $page['h1'] ?: 'Food Waste to Biogas',
    'description' => ($page['content'] ?? '') ?: 'Anaerobic digestion is a natural biological process, carried out under controlled conditions, that turns organic food waste into renewable biogas.',
    'crumbs' => [['Food Waste to Biogas', 'food-waste-to-biogas']], 'image' => 'assets/images/photos/biogas-hero.jpg',
]) ?>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'The science', 'title' => 'What is anaerobic digestion?']) ?>
        <p>In anaerobic digestion, microorganisms break down organic material in the absence of oxygen, inside sealed tanks called digesters. As they digest food waste, they release biogas, a mixture made up mainly of methane and carbon dioxide.</p>
        <p class="mb-0">The process is well established worldwide for treating food and other organic waste. Because it is enclosed and controlled, the gas is captured for use instead of escaping as it would when food waste rots in a landfill.</p>
      </div>
      <div class="col-lg-6"><?= component('media', ['src' => 'assets/images/photos/digester.jpg', 'alt' => 'Anaerobic digester tanks with gas holder domes', 'icon' => 'flame']) ?></div>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Process', 'title' => 'From food waste to energy, step by step']) ?>
    <div class="flow">
      <div class="flow-item" data-reveal><h3>Receiving & checking</h3><p>Collected food waste is received and checked so that non-organic contamination is removed.</p></div>
      <div class="flow-item" data-reveal><h3>Preparation</h3><p>The waste is prepared, typically shredded and mixed into a consistent feedstock for the digester.</p></div>
      <div class="flow-item" data-reveal><h3>Digestion</h3><p>In sealed digesters, microorganisms break the material down without oxygen and produce biogas.</p></div>
      <div class="flow-item" data-reveal><h3>Gas capture & use</h3><p>Biogas is collected and can be used as a fuel for heating, cooking or electricity generation.</p></div>
      <div class="flow-item" data-reveal><h3>Digestate</h3><p>What remains is a nutrient-containing digestate, processed further for potential agricultural use.</p></div>
    </div>
  </div>
</section>

<section class="section section-forest on-dark">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Benefits', 'title' => 'Why biogas from food waste makes sense']) ?>
    <div class="row g-3">
      <?php foreach ([
          ['flame', 'Renewable fuel', 'Biogas comes from waste, not fossil sources, and can replace conventional fuels.'],
          ['recycle', 'Less landfill', 'Food waste is treated instead of being dumped, where it would decompose uncontrolled.'],
          ['sprout', 'Nutrients recovered', 'Digestate keeps much of the original nutrient content for potential use on land.'],
          ['factory', 'Proven technology', 'Anaerobic digestion is a widely used, well-understood treatment process.'],
      ] as [$icon, $title, $text]): ?>
        <div class="col-sm-6 col-lg-3"><div class="tile"><?= icon($icon) ?><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div></div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6"><?= component('media', ['src' => 'assets/images/photos/renewable.jpg', 'alt' => 'Renewable energy infrastructure at an industrial facility', 'icon' => 'flame']) ?></div>
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'Your role', 'title' => 'Better segregation, better biogas']) ?>
        <p>Digestion works best with clean food waste. Plastic, glass, metal and other non-organic items cannot be digested and have to be removed. Good segregation in your kitchen directly improves what the process can recover.</p>
        <a class="btn btn-primary mt-2" href="<?= site_url('food-waste-collection') ?>">See how collection works <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</section>

<?= component('cta', ['title' => 'Send your food waste to biogas, not landfill', 'text' => 'Set up scheduled collection for your kitchen or facility.']) ?>

<?= $this->endSection() ?>
