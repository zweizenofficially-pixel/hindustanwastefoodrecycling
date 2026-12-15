<?php /** @var array $post (with category_name, category_slug, featured_path, featured_alt) @var string $tag heading tag */ $tag ??= 'h2'; ?>
<article class="post-card" data-reveal>
  <?= component('media', ['src' => $post['featured_path'] ?? '', 'alt' => $post['featured_alt'] ?: $post['title'], 'icon' => 'sprout', 'ratio' => '16x9']) ?>
  <div class="post-body">
    <div class="post-meta mb-2">
      <?php if (! empty($post['category_name'])): ?><a href="<?= site_url('knowledge-centre/category/' . $post['category_slug']) ?>"><?= e($post['category_name']) ?></a> · <?php endif ?>
      <time datetime="<?= e(date('Y-m-d', strtotime($post['published_at']))) ?>"><?= e(date('j M Y', strtotime($post['published_at']))) ?></time>
    </div>
    <<?= $tag ?> class="mb-2"><a href="<?= site_url('knowledge-centre/' . $post['slug']) ?>"><?= e($post['title']) ?></a></<?= $tag ?>>
    <?php if (! empty($post['excerpt'])): ?><p class="text-muted-hw mb-3"><?= e($post['excerpt']) ?></p><?php endif ?>
    <a class="link-arrow mt-auto" href="<?= site_url('knowledge-centre/' . $post['slug']) ?>" aria-hidden="true" tabindex="-1">Read article <?= icon('arrow') ?></a>
  </div>
</article>
