<?php
// AI declaration: see views/layout/header.php (storefront pages and shared layout).
/** Expects $filters and $sort; $listingPath optional. */
$sidebarCategories = get_all_categories_ctr();
$sidebarBrands     = get_all_brands_ctr();
$listingPath       = $listingPath ?? 'views/all_products.php';
$f                 = $filters ?? ['cat' => 0, 'brand' => 0, 'q' => '', 'min' => '', 'max' => '', 'deals' => 0];
$link = fn(array $changes) => url($listingPath, array_merge(
    ['q' => $f['q'], 'cat' => $f['cat'] ?: null, 'brand' => $f['brand'] ?: null, 'min' => $f['min'], 'max' => $f['max'], 'deals' => $f['deals'] ?: null, 'sort' => $sort ?? null],
    $changes
));
?>
<aside class="sidebar" aria-label="Filter products">
  <a class="deal-toggle <?= $f['deals'] ? 'is-on' : '' ?>" href="<?= e($link(['deals' => $f['deals'] ? null : 1])) ?>" role="switch" aria-checked="<?= $f['deals'] ? 'true' : 'false' ?>">
    <span class="deal-toggle__switch" aria-hidden="true"></span> On sale only
  </a>
  <details class="sidebar__panel" open>
    <summary>Categories</summary>
    <ul>
      <li><a class="<?= !$f['cat'] ? 'is-active' : '' ?>" href="<?= e($link(['cat' => null])) ?>">All categories</a></li>
      <?php foreach ($sidebarCategories as $c): ?>
        <li>
          <a class="<?= (int) $f['cat'] === (int) $c['cat_id'] ? 'is-active' : '' ?>" href="<?= e($link(['cat' => $c['cat_id']])) ?>">
            <?= e($c['cat_name']) ?> <span class="count"><?= (int) $c['product_count'] ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </details>

  <details class="sidebar__panel" open>
    <summary>Brands</summary>
    <ul>
      <li><a class="<?= !$f['brand'] ? 'is-active' : '' ?>" href="<?= e($link(['brand' => null])) ?>">All brands</a></li>
      <?php foreach ($sidebarBrands as $b): ?>
        <li>
          <a class="<?= (int) $f['brand'] === (int) $b['brand_id'] ? 'is-active' : '' ?>" href="<?= e($link(['brand' => $b['brand_id']])) ?>">
            <?= e($b['brand_name']) ?> <span class="count"><?= (int) $b['product_count'] ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </details>

  <details class="sidebar__panel" open>
    <summary>Price (GH₵)</summary>
    <form method="get" action="<?= e(url($listingPath)) ?>" class="price-filter">
      <?php foreach (['q' => $f['q'], 'cat' => $f['cat'] ?: '', 'brand' => $f['brand'] ?: '', 'deals' => $f['deals'] ?: '', 'sort' => $sort ?? ''] as $k => $v): if ($v === '' || $v === null) continue; ?>
        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
      <?php endforeach; ?>
      <label><span class="sr-only">Minimum price</span><input type="number" name="min" min="0" step="1" placeholder="Min" value="<?= e($f['min']) ?>"></label>
      <span>–</span>
      <label><span class="sr-only">Maximum price</span><input type="number" name="max" min="0" step="1" placeholder="Max" value="<?= e($f['max']) ?>"></label>
      <button class="btn btn--small" type="submit">Go</button>
    </form>
  </details>

  <?php if ($f['cat'] || $f['brand'] || $f['deals'] || $f['min'] !== '' || $f['max'] !== ''): ?>
    <a class="sidebar__clear" href="<?= e(url($listingPath, ['q' => $f['q']])) ?>">Clear all filters</a>
  <?php endif; ?>
</aside>
