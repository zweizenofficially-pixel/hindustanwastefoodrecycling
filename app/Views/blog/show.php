<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$crumbs = [['Knowledge Centre', 'knowledge-centre']];
if ($post['category_name']) {
    $crumbs[] = [$post['category_name'], 'knowledge-centre/category/' . $post['category_slug']];
}
$crumbs[] = [$post['title'], 'knowledge-centre/' . $post['slug']];
?>
<article>
  <header class="hero hero-inner">
    <div class="container">
      <?= component('breadcrumb', ['crumbs' => $crumbs]) ?>
      <div class="col-lg-9 px-0">
        <h1 class="mb-3"><?= e($post['title']) ?></h1>
        <p class="mb-0">
          <time datetime="<?= e(date('c', strtotime($post['published_at']))) ?>"><?= e(date('j F Y', strtotime($post['published_at']))) ?></time>
          <?php if ($post['category_name']): ?> · <?= e($post['category_name']) ?><?php endif ?>
        </p>
      </div>
    </div>
  </header>

  <div class="section">
    <div class="container">
      <?php if (! empty($post['featured_path'])): ?>
        <div class="mb-5 col-lg-10 px-0"><?= component('media', ['src' => $post['featured_path'], 'alt' => $post['featured_alt'] ?: $post['title'], 'ratio' => '16x9', 'eager' => true]) ?></div>
      <?php endif ?>
      <div class="prose">
        <?php // Content is sanitized when saved in the admin (Phase 6). ?>
        <?= tok(\App\Libraries\HtmlSanitizer::clean($post['content']), true) ?><?php /* cleaned on save too; again here in case a row was edited outside the admin */ ?>
      </div>
    </div>
  </div>
</article>

<?php if ($related): ?>
<section class="section section-natural">
  <div class="container">
    <h2 class="mb-4">Related articles</h2>
    <div class="row g-4">
      <?php foreach ($related as $r): ?><div class="col-md-6 col-lg-4"><?= component('post_card', ['post' => $r, 'tag' => 'h3']) ?></div><?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<?= component('cta', ['title' => 'Ready to recycle your food waste?']) ?>
<?= $this->endSection() ?>
