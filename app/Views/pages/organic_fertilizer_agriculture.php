<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= component('page_hero', [
    'scene' => 'fertilizer',
    'eyebrow' => 'Organic fertilizer & agriculture', 'title' => $page['h1'] ?: 'Organic Fertilizer and Agriculture',
    'description' => ($page['content'] ?? '') ?: 'After biogas is produced, the remaining digestate is processed for potential use as an organic input for agriculture, closing the loop from food to soil.',
    'crumbs' => [['Organic Fertilizer & Agriculture', 'organic-fertilizer-agriculture']], 'image' => 'assets/images/photos/agriculture-hero.jpg',
]) ?>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'Digestate', 'title' => 'What is left after digestion']) ?>
        <p>Anaerobic digestion converts part of the organic matter in food waste into biogas. The material that remains, called digestate, still contains organic matter and plant nutrients such as nitrogen, phosphorus and potassium.</p>
        <p class="mb-0">Rather than treating digestate as waste, it can be processed by separating, drying, stabilising or composting it, so that it becomes a material that may be suitable for agricultural applications.</p>
      </div>
      <div class="col-lg-6"><?= component('media', ['src' => 'assets/images/photos/soil.jpg', 'alt' => 'Hands holding dark organic soil with a young seedling', 'icon' => 'sprout']) ?></div>
    </div>
  </div>
</section>

<section class="section section-natural">
  <div class="container">
    <?= component('section_heading', ['eyebrow' => 'Potential applications', 'title' => 'How processed digestate can be used', 'center' => true]) ?>
    <div class="row g-4">
      <?php foreach ([
          ['sprout', 'Soil conditioning', 'Organic matter can help improve soil structure and water retention.'],
          ['recycle', 'Nutrient recycling', 'Nutrients from food are returned to the land instead of being lost.'],
          ['check', 'Organic farming inputs', 'Suitably processed and tested material may complement organic farming practices.'],
      ] as [$icon, $title, $text]): ?>
        <div class="col-md-4"><?= component('service_card', compact('icon', 'title', 'text')) ?></div>
      <?php endforeach ?>
    </div>
    <p class="note-box mt-5 mb-0">Any product sold as fertilizer must meet applicable quality standards and regulations, and its suitability depends on testing of the processed material. Product availability and specifications will be published here once confirmed.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6"><?= component('media', ['src' => 'assets/images/photos/farm.jpg', 'alt' => 'Green crop rows on an organic farm', 'icon' => 'sprout']) ?></div>
      <div class="col-lg-6">
        <?= component('section_heading', ['eyebrow' => 'Farmers & agri businesses', 'title' => 'Interested in organic inputs?']) ?>
        <p>If you are a farmer, farmer producer organisation, nursery or agri-business interested in organic inputs from food waste, register your interest and we will keep you informed.</p>
        <a class="btn btn-primary mt-2" href="<?= site_url('contact-us') ?>">Register interest <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</section>

<?= component('cta', ['title' => 'Every collection starts the cycle', 'text' => 'Food waste collected from your site becomes biogas and organic material.']) ?>

<?= $this->endSection() ?>
