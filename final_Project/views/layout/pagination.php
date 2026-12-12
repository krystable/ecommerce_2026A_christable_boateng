<?php
// AI declaration: see views/layout/header.php (storefront pages and shared layout).
/** Pagination partial. Expects $result (page, pages) and $pageLink(callable int => url). */
if ($result['pages'] <= 1) return;
$cur = $result['page'];
?>
<nav class="pagination" aria-label="Pages">
  <?php if ($cur > 1): ?><a href="<?= e($pageLink($cur - 1)) ?>" rel="prev">‹ Prev</a><?php endif; ?>
  <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
    <?php if ($i === $cur): ?>
      <span class="is-current" aria-current="page"><?= $i ?></span>
    <?php elseif ($i === 1 || $i === $result['pages'] || abs($i - $cur) <= 2): ?>
      <a href="<?= e($pageLink($i)) ?>"><?= $i ?></a>
    <?php elseif (abs($i - $cur) === 3): ?>
      <span>…</span>
    <?php endif; ?>
  <?php endfor; ?>
  <?php if ($cur < $result['pages']): ?><a href="<?= e($pageLink($cur + 1)) ?>" rel="next">Next ›</a><?php endif; ?>
</nav>
