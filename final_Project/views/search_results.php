<?php
// AI declaration: see views/layout/header.php (storefront pages and shared layout).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$filters = listing_filters($_GET);
$sort    = listing_sort($_GET['sort'] ?? null);
$q       = $filters['q'];

if ($q === '') {
    redirect('views/all_products.php');
}

$result      = get_products_page_ctr($filters, $sort, (int) ($_GET['page'] ?? 1));
$listingPath = 'views/search_results.php';
$baseQuery   = ['q' => $q, 'cat' => $filters['cat'] ?: null, 'brand' => $filters['brand'] ?: null, 'min' => $filters['min'], 'max' => $filters['max'], 'deals' => $filters['deals'] ?: null];
$pageLink    = fn(int $n) => url($listingPath, array_merge($baseQuery, ['sort' => $sort, 'page' => $n > 1 ? $n : null]));

$pageTitle = 'Search: ' . $q;
include __DIR__ . '/layout/header.php';
?>

<div class="container page">
  <nav class="breadcrumbs" aria-label="Breadcrumb">
    <a href="<?= e(url('index.php')) ?>">Home</a> <span>/</span> <span aria-current="page">Search</span>
  </nav>

  <div class="listing">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>

    <section class="listing__main">
      <div class="listing__bar">
        <div>
          <h1>Results for “<?= e($q) ?>”</h1>
          <p class="muted"><?= (int) $result['total'] ?> product<?= $result['total'] === 1 ? '' : 's' ?> found</p>
        </div>
        <form method="get" class="sort-form">
          <?php foreach ($baseQuery as $k => $v): if ($v === null || $v === '' || $v === 0) continue; ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
          <?php endforeach; ?>
          <label for="sort">Sort by</label>
          <select id="sort" name="sort" data-autosubmit>
            <option value="">Best match</option>
            <option value="price_asc"  <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
            <option value="name"       <?= $sort === 'name' ? 'selected' : '' ?>>Name A–Z</option>
          </select>
          <noscript><button class="btn btn--small" type="submit">Apply</button></noscript>
        </form>
      </div>

      <?php if (!$result['items']): ?>
        <div class="empty">
          <h2>We couldn’t find “<?= e($q) ?>”</h2>
          <p>Check the spelling or try a broader term like <a href="<?= e(url('views/search_results.php', ['q' => 'tv'])) ?>">tv</a>,
             <a href="<?= e(url('views/search_results.php', ['q' => 'fridge'])) ?>">fridge</a> or
             <a href="<?= e(url('views/search_results.php', ['q' => 'air conditioner'])) ?>">air conditioner</a>.</p>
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
