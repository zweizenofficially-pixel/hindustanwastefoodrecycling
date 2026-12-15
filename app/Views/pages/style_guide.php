<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= component('page_hero', [
    'eyebrow'     => 'Design system',
    'title'       => 'Style Guide',
    'description' => 'Brand colours, typography and the reusable components used across every page.',
    'crumbs'      => [['Style Guide', 'style-guide']],
    'actions'     => '<a class="btn btn-primary" href="#components">View components</a><a class="btn btn-light-outline" href="#colours">Colours</a>',
]) ?>

<section class="section" id="colours">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Foundations', 'title' => 'Brand colours', 'intro' => 'The five brand colours from the brief, plus the supporting tones used for contrast and states.']) ?>
    <div class="row g-3">
      <?php foreach ([
          ['Deep Forest Green', '#14532D', 'Primary surfaces, headings'], ['Eco Green', '#22A447', 'Accents, focus'],
          ['Dark Charcoal', '#202B28', 'Body text, footer'], ['White', '#FFFFFF', 'Backgrounds'],
          ['Light Natural', '#F3F7F1', 'Alternate sections'], ['Eco Green 600', '#1C8A3C', 'Buttons, links (AA on white)'],
          ['Forest 900', '#0E3B20', 'Top bar, hero overlay'], ['Leaf 100', '#E3F1E4', 'Icon tiles, active nav'],
      ] as [$name, $hex, $use]): ?>
        <div class="col-6 col-md-3">
          <div class="swatch"><div class="swatch-chip" style="background: <?= e($hex) ?>"></div>
            <div class="swatch-meta"><strong class="d-block"><?= e($name) ?></strong><code><?= e($hex) ?></code><span class="d-block text-muted-hw"><?= e($use) ?></span></div>
          </div>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Foundations', 'title' => 'Typography', 'intro' => 'Manrope for headings, Inter for body text. Both are self-hosted variable fonts.']) ?>
    <div class="row g-5">
      <div class="col-lg-6">
        <p class="h1">Heading 1: Food waste to clean energy</p>
        <p class="h2">Heading 2: Scientific processing</p>
        <p class="h3">Heading 3: Scheduled collection</p>
      </div>
      <div class="col-lg-6">
        <span class="eyebrow">Eyebrow label</span>
        <p class="lead">Lead paragraph. Used directly under page and section headings to introduce the topic in one or two sentences.</p>
        <p>Body text. Regular paragraphs use Inter at 17px with a 1.7 line height for comfortable reading on every screen size. <a href="#">Inline links</a> use the darker eco green.</p>
        <a class="link-arrow" href="#">Arrow link <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</section>

<section class="section" id="components">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Components', 'title' => 'Buttons']) ?>
    <div class="d-flex flex-wrap gap-3 mb-5">
      <a class="btn btn-primary" href="#">Request Collection <?= icon('arrow') ?></a>
      <a class="btn btn-forest" href="#">Forest button</a>
      <a class="btn btn-outline-forest" href="#">Outline button</a>
      <a class="btn btn-whatsapp" href="#"><?= icon('whatsapp') ?> WhatsApp</a>
      <a class="btn btn-primary btn-sm" href="#">Small</a>
    </div>

    <?= component('section_heading', ['eyebrow' => 'Components', 'title' => 'Service cards']) ?>
    <div class="row g-4">
      <?php foreach ([
          ['truck', 'Food Waste Collection', 'Scheduled collection from restaurants, hotels, hospitals, caterers and institutions.', 'food-waste-collection'],
          ['flame', 'Food Waste to Biogas', 'Organic waste processed through anaerobic digestion to produce renewable biogas.', 'food-waste-to-biogas'],
          ['sprout', 'Organic Fertilizer', 'Digestate processed for potential use in agriculture as an organic input.', 'organic-fertilizer-agriculture'],
          ['factory', 'Industrial Partnerships', 'Large-volume organic waste programmes for industrial and commercial sites.', 'industrial-commercial-partnerships'],
      ] as [$icon, $title, $text, $path]): ?>
        <div class="col-md-6 col-xl-3"><?= component('service_card', compact('icon', 'title', 'text', 'path')) ?></div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'Components', 'title' => 'Process steps and image slot', 'intro' => 'Numbered steps explain processes. Image slots hold licensed photography (added in Phase 4).']) ?>
        <div class="d-grid gap-4">
          <?php foreach ([['Segregated collection', 'Waste is collected on a fixed schedule.'], ['Processing', 'Organic waste goes to anaerobic digestion.'], ['Outputs', 'Biogas and digestate for further use.']] as $n => [$step, $text]): ?>
            <div class="step"><span class="step-num"><?= $n + 1 ?></span><h3 class="h5 mb-1"><?= e($step) ?></h3><p class="mb-0 text-muted-hw"><?= e($text) ?></p></div>
          <?php endforeach ?>
        </div>
      </div>
      <div class="col-lg-6"><div class="img-placeholder">Image slot (4:3): industrial biogas plant photo</div></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Components', 'title' => 'Form fields', 'intro' => 'Base styling only. Validation and AJAX submission come in Phase 7.']) ?>
    <div class="form-panel col-lg-8 px-4">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="sg-name">Name</label><input class="form-control" id="sg-name" placeholder="Your name"></div>
        <div class="col-md-6"><label class="form-label" for="sg-type">Establishment type</label><select class="form-select" id="sg-type"><option>Restaurant</option><option>Hotel</option></select></div>
        <div class="col-12"><label class="form-label" for="sg-msg">Message</label><textarea class="form-control" id="sg-msg" rows="3"></textarea></div>
        <div class="col-12"><button class="btn btn-primary" type="button">Submit</button></div>
      </div>
    </div>
  </div>
</section>

<?= component('cta', ['title' => 'Ready to recycle your food waste?', 'text' => 'Tell us about your site and we will share the collection process and details.']) ?>

<?= $this->endSection() ?>
