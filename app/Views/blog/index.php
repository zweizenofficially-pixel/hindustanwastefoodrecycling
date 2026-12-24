<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$crumbs = [['Knowledge Centre', 'knowledge-centre']];
if ($category) {
    $crumbs[] = [$category['name'], 'knowledge-centre/category/' . $category['slug']];
}
?>
<?php // An admin-edited hero (first section) replaces the standard header; other sections follow the articles.
$hero = ($sections[0]['type'] ?? '') === 'hero' ? array_shift($sections) : null; ?>
<?php if ($hero): ?>
<?= \App\Libraries\Sections::render([$hero], $page) ?>
<?php else: ?>
<?= component('page_hero', [
    'eyebrow' => 'Knowledge Centre',
    'title' => $category ? $category['name'] : (($page['h1'] ?? '') ?: 'Knowledge Centre'),
    'description' => $category ? ($category['description'] ?: null) : 'Practical articles on food waste management, segregation, biogas and organic agriculture.',
    'crumbs' => $crumbs,
]) ?>
<?php endif ?>

<section class="section">
  <div class="container">
    <?php if ($categories): ?>
      <nav class="d-flex flex-wrap gap-2 mb-5" aria-label="Categories">
        <a class="chip<?= $category ? '' : ' active' ?>" href="<?= site_url('knowledge-centre') ?>"<?= $category ? '' : ' aria-current="page"' ?>>All articles</a>
        <?php foreach ($categories as $c): ?>
          <a class="chip<?= ($category['id'] ?? null) === $c['id'] ? ' active' : '' ?>" href="<?= site_url('knowledge-centre/category/' . $c['slug']) ?>"<?= ($category['id'] ?? null) === $c['id'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
        <?php endforeach ?>
      </nav>
    <?php endif ?>

    <?php if ($posts): ?>
      <div class="row g-4">
        <?php foreach ($posts as $post): ?><div class="col-md-6 col-lg-4"><?= component('post_card', ['post' => $post]) ?></div><?php endforeach ?>
      </div>
      <div class="mt-5 d-flex justify-content-center"><?= $pager->links('default', 'bootstrap') ?></div>
    <?php else: ?>
      <div class="empty-state">
        <h2 class="h4">Articles are on their way</h2>
        <p class="text-muted-hw mb-4">We are preparing practical guides on food waste segregation, collection and biogas. In the meantime, we are happy to answer your questions directly.</p>
        <a class="btn btn-primary" href="<?= site_url('contact-us') ?>">Ask a question</a>
      </div>
    <?php endif ?>
  </div>
</section>

<?= $sections ? \App\Libraries\Sections::render($sections, $page) : component('cta', ['title' => 'Ready to recycle your food waste?']) ?>
<?= $this->endSection() ?>
