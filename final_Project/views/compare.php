<?php
// AI declaration: see controllers/ReviewController.php (reviews, wishlist and compare).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/layout/ui.php';

$products = get_compare_products_ctr((string) ($_GET['ids'] ?? ''));

$labels = [];
$specs  = [];
foreach ($products as $p) {
    $specs[$p['product_id']] = product_specs($p);
    foreach (array_keys($specs[$p['product_id']]) as $k) if (!is_int($k)) $labels[$k] = true;
}
$labels = array_keys($labels);
$cats = array_unique(array_column($products, 'cat_name'));

$pageTitle = 'Compare products';
include __DIR__ . '/layout/header.php';
?>

<div class="container page">
  <div class="section__head">
    <h1>Compare products</h1>
    <?php if ($products): ?><button class="btn btn--small btn--ghost" type="button" data-compare-clear>Clear all</button><?php endif; ?>
  </div>

  <?php if (count($products) < 2): ?>
    <div class="empty">
      <h2><?= $products ? 'Add one more product' : 'Nothing to compare yet' ?></h2>
      <p>Tick <strong>Compare</strong> on up to 4 products, then open the compare bar at the bottom of the screen.</p>
      <a class="btn" href="<?= e(url('views/all_products.php')) ?>">Browse products</a>
    </div>
  <?php endif; ?>

  <?php if ($products): ?>
    <?php if (count($cats) > 1): ?>
      <p class="notice">You are comparing products from different categories (<?= e(implode(', ', $cats)) ?>), so some rows only apply to one of them.</p>
    <?php endif; ?>
    <div class="table-wrap compare-wrap">
      <table class="table compare" style="--cols: <?= count($products) ?>">
        <thead>
          <tr>
            <th scope="row" class="sr-only">Product</th>
            <?php foreach ($products as $p): $off = discount_percent($p); ?>
              <th scope="col">
                <div class="compare__head">
                  <button class="compare__remove" type="button" data-compare-remove="<?= (int) $p['product_id'] ?>" aria-label="Remove <?= e($p['product_title']) ?>">×</button>
                  <a href="<?= e(url('views/single_product.php', ['id' => $p['product_id']])) ?>">
                    <img src="<?= e(image_url($p['product_image'])) ?>" alt="" width="160" height="160">
                    <strong><?= e($p['product_title']) ?></strong>
                  </a>
                  <p class="price"><strong><?= e(money($p['product_price'])) ?></strong><?php if ($off): ?> <s><?= e(money($p['product_old_price'])) ?></s><?php endif; ?></p>
                  <form method="post" action="<?= e(url('actions/add_to_cart_action.php')) ?>" data-add-to-cart>
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                    <input type="hidden" name="qty" value="1">
                    <button class="btn btn--small" type="submit" <?= (int) $p['product_stock'] > 0 ? '' : 'disabled' ?>>Add to cart</button>
                  </form>
                </div>
              </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <tr><th scope="row">Rating</th>
            <?php foreach ($products as $p): ?><td><?= (int) $p['review_count'] ? stars_html((float) $p['avg_rating']) . ' ' . e(number_format((float) $p['avg_rating'], 1)) . ' <span class="muted">(' . (int) $p['review_count'] . ')</span>' : '<span class="muted">No reviews</span>' ?></td><?php endforeach; ?></tr>
          <tr><th scope="row">Brand</th><?php foreach ($products as $p): ?><td><?= e($p['brand_name']) ?></td><?php endforeach; ?></tr>
          <tr><th scope="row">Category</th><?php foreach ($products as $p): ?><td><?= e($p['cat_name']) ?></td><?php endforeach; ?></tr>
          <tr><th scope="row">You save</th><?php foreach ($products as $p): $off = discount_percent($p); ?><td><?= $off ? e(money((float) $p['product_old_price'] - (float) $p['product_price'])) . ' (' . $off . '%)' : '—' ?></td><?php endforeach; ?></tr>
          <?php foreach ($labels as $label): ?>
            <tr><th scope="row"><?= e($label) ?></th>
              <?php foreach ($products as $p): ?><td><?= e($specs[$p['product_id']][$label] ?? '—') ?></td><?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
          <tr><th scope="row">Availability</th><?php foreach ($products as $p): $s = (int) $p['product_stock']; ?><td><?= $s > 5 ? 'In stock' : ($s > 0 ? "Only {$s} left" : 'Out of stock') ?></td><?php endforeach; ?></tr>
          <tr><th scope="row">Delivery</th><?php foreach ($products as $p): ?><td><?= (float) $p['product_price'] >= FREE_DELIVERY_THRESHOLD ? 'Free' : e(money(DELIVERY_FEE)) ?></td><?php endforeach; ?></tr>
          <tr><th scope="row">Warranty</th><?php foreach ($products as $p): ?><td>2 years</td><?php endforeach; ?></tr>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
