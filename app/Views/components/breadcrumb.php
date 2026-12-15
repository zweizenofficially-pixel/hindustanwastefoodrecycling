<?php
/**
 * @var array  $crumbs [[label, path], …]; the last item is the current page (path ignored). Home is prepended.
 * @var string $variant 'dark' (on hero) or 'light'
 */
$all = array_merge([['Home', '/']], $crumbs ?? []);
$last = count($all) - 1;
?>
<nav aria-label="Breadcrumb">
  <ol class="breadcrumb<?= ($variant ?? 'dark') === 'light' ? ' breadcrumb-light' : '' ?>">
    <?php foreach ($all as $i => [$label, $path]): ?>
      <?php if ($i === $last): ?>
        <li class="breadcrumb-item active" aria-current="page"><?= e($label) ?></li>
      <?php else: ?>
        <li class="breadcrumb-item"><a href="<?= site_url($path) ?>"><?= e($label) ?></a></li>
      <?php endif ?>
    <?php endforeach ?>
  </ol>
</nav>
<?php
// BreadcrumbList structured data
$items = [];
foreach ($all as $i => [$label, $path]) {
    $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => $i === $last ? current_url() : site_url($path)];
}
echo json_ld(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items]);
