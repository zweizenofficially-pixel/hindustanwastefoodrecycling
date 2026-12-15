<?php
/** Bootstrap 5 pagination. @var \CodeIgniter\Pager\PagerRenderer $pager */
if ($pager->getPageCount() <= 1) {
    return;
}
$pager->setSurroundCount(2);
?>
<nav aria-label="Pagination">
  <ul class="pagination flex-wrap mb-0">
    <?php if ($pager->hasPrevious()): ?>
      <li class="page-item"><a class="page-link" href="<?= $pager->getFirst() ?>">First</a></li>
      <li class="page-item"><a class="page-link" href="<?= $pager->getPrevious() ?>" aria-label="Previous">&lsaquo;</a></li>
    <?php endif ?>
    <?php foreach ($pager->links() as $link): ?>
      <li class="page-item<?= $link['active'] ? ' active' : '' ?>"><a class="page-link" href="<?= $link['uri'] ?>"<?= $link['active'] ? ' aria-current="page"' : '' ?>><?= $link['title'] ?></a></li>
    <?php endforeach ?>
    <?php if ($pager->hasNext()): ?>
      <li class="page-item"><a class="page-link" href="<?= $pager->getNext() ?>" aria-label="Next">&rsaquo;</a></li>
      <li class="page-item"><a class="page-link" href="<?= $pager->getLast() ?>">Last</a></li>
    <?php endif ?>
  </ul>
</nav>
