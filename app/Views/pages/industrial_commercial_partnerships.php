<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= component('page_hero', [
    'scene' => 'industry',
    'eyebrow' => 'Industrial & commercial partnerships', 'title' => $page['h1'] ?: 'Industrial and Commercial Partnerships',
    'description' => ($page['content'] ?? '') ?: 'For food processors, hospitality groups, institutions and other large organic waste generators that need a structured, dependable programme.',
    'crumbs' => [['Industrial & Commercial Partnerships', 'industrial-commercial-partnerships']], 'image' => 'assets/images/photos/industrial-hero.jpg',
    'actions' => '<a class="btn btn-primary" href="#partner">Partner with us ' . icon('arrow') . '</a>',
]) ?>

<section class="section">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Who we partner with', 'title' => 'Organisations with significant food waste', 'center' => true]) ?>
    <div class="row g-4">
      <?php foreach ([
          ['factory', 'Food & beverage processing', 'Organic by-products and off-specification food from production lines.'],
          ['network', 'Hospitality groups', 'Hotels, restaurant chains and banquet operators across several sites.'],
          ['campus', 'Institutions & campuses', 'Hospitals, universities, corporate campuses and residential institutions.'],
          ['market', 'Retail & markets', 'Supermarkets, wholesale markets and food distribution centres.'],
      ] as [$motif, $title, $text]): ?>
        <div class="col-md-6 col-xl-3"><?= component('service_card', compact('motif', 'title', 'text')) ?></div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'What a partnership includes', 'title' => 'A programme, not just a pickup']) ?>
        <ul class="check-list">
          <li>Assessment of your waste streams, volumes and sites</li>
          <li>Collection schedules aligned with production or service hours</li>
          <li>Segregation guidance and training support for your staff</li>
          <li>A dedicated point of contact for all locations</li>
          <li>Collection records to support your waste-management reporting</li>
        </ul>
      </div>
      <div class="col-lg-6" data-reveal><?= component('scene', ['scene' => 'network']) ?></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Getting started', 'title' => 'How a partnership begins']) ?>
    <div class="flow">
      <div class="flow-item" data-reveal><?= component('motif', ['motif' => 'enquiry']) ?><h3>Initial enquiry</h3><p>Share your company, industry, locations, daily quantity and waste type.</p></div>
      <div class="flow-item" data-reveal><?= component('motif', ['motif' => 'discuss']) ?><h3>Discussion</h3><p>We review your requirements and the waste streams involved.</p></div>
      <div class="flow-item" data-reveal><?= component('motif', ['motif' => 'proposal']) ?><h3>Proposal</h3><p>We propose a collection plan and terms suited to your operation.</p></div>
      <div class="flow-item" data-reveal><?= component('motif', ['motif' => 'onboard']) ?><h3>Onboarding</h3><p>Segregation set-up at site, then scheduled collection begins.</p></div>
    </div>
  </div>
</section>

<section class="section section-natural" id="partner">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <?= component('section_heading', ['eyebrow' => 'Partner with us', 'title' => 'Tell us about your requirement', 'intro' => 'Company name, contact person, industry, business location, daily waste quantity and waste type help us respond quickly.']) ?>
      </div>
      <div class="col-lg-7">
        <?= component('enquiry_panel', ['form' => 'industrial', 'title' => 'Industrial partnership enquiry', 'intro' => 'Contact us directly and we will arrange a discussion.']) ?>
      </div>
    </div>
  </div>
</section>

<?= $this->endSection() ?>
