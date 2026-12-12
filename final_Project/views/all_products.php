<?php
// AI declaration: see views/layout/header.php (storefront pages and shared layout).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/SeasonController.php';

$filters = listing_filters($_GET);
$sort    = listing_sort($_GET['sort'] ?? null);
$result  = get_products_page_ctr($filters, $sort, (int) ($_GET['page'] ?? 1));

$heading = 'All products';
if ($filters['cat'] && ($c = get_category_ctr($filters['cat']))) $heading = $c['cat_name'];
if ($filters['brand'] && ($b = get_brand_ctr($filters['brand']))) $heading .= ' · ' . $b['brand_name'];
if ($filters['deals']) $heading = $heading === 'All products' ? 'Deals of the week' : $heading . ' deals';
$season = $filters['season'] ? get_season_ctr($filters['season']) : null;
if ($season) $heading = $season['season_name'];
$headerImage = $filters['cat'] && isset($c) ? category_image($c['cat_name']) : null;

$listingPath = 'views/all_products.php';
$baseQuery = ['cat' => $filters['cat'] ?: null, 'brand' => $filters['brand'] ?: null, 'min' => $filters['min'], 'max' => $filters['max'], 'deals' => $filters['deals'] ?: null, 'season' => $filters['season'] ?: null, 'q' => $filters['q']];
$pageLink  = fn(int $n) => url($listingPath, array_merge($baseQuery, ['sort' => $sort, 'page' => $n > 1 ? $n : null]));

$pageTitle = $heading;
include __DIR__ . '/layout/header.php';
?>

<div class="container page">
  <nav class="breadcrumbs" aria-label="Breadcrumb">
    <a href="<?= e(url('index.php')) ?>">Home</a> <span>/</span> <span aria-current="page"><?= e($heading) ?></span>
  </nav>

  <div class="listing">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>

    <section class="listing__main">
      <div class="listing__bar">
        <div class="listing__title">
          <?php if ($headerImage): ?><img src="<?= e($headerImage) ?>" alt="" width="56" height="56"><?php endif; ?>
          <div>
          <h1><?= e($heading) ?></h1>
          <p class="muted"><?= (int) $result['total'] ?> product<?= $result['total'] === 1 ? '' : 's' ?><?php if ($season): ?>
            · <?= (int) $season['discount_pct'] ?>% off <?= e(season_scope_label($season)) ?>, <?= $season['status'] === 'Live' ? 'ends ' . e(date('j M, g:ia', strtotime($season['ends_at']))) : 'this sale is not running right now' ?><?php endif; ?></p>
          </div>
        </div>
        <form method="get" class="sort-form">
          <?php foreach ($baseQuery as $k => $v): if ($v === null || $v === '' || $v === 0) continue; ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
          <?php endforeach; ?>
          <label for="sort">Sort by</label>
          <select id="sort" name="sort" data-autosubmit>
            <option value="">Recommended</option>
            <option value="price_asc"  <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
            <option value="discount"   <?= $sort === 'discount' ? 'selected' : '' ?>>Biggest discount</option>
            <option value="newest"     <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="rating"     <?= $sort === 'rating' ? 'selected' : '' ?>>Top rated</option>
            <option value="name"       <?= $sort === 'name' ? 'selected' : '' ?>>Name A–Z</option>
          </select>
          <noscript><button class="btn btn--small" type="submit">Apply</button></noscript>
        </form>
      </div>

      <?php if (!$result['items']): ?>
        <div class="empty">
          <h2>No products match these filters</h2>
          <p>Try removing a filter or <a href="<?= e(url('views/all_products.php')) ?>">browse everything</a>.</p>
        </div>
      <?php else: ?>
        <div class="product-grid">
          <?php foreach ($result['items'] as $p) include __DIR__ . '/layout/product_card.php'; ?>
        </div>
        <?php include __DIR__ . '/layout/pagination.php'; ?>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
