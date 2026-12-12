<?php
// AI declaration: see controllers/ReviewController.php (reviews, wishlist and compare).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/WishlistController.php';

require_login();

$products = get_wishlist_products_ctr((int) current_customer_id());

$pageTitle = 'My wishlist';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page">
  <a class="back-link" href="<?= e(url('views/account/my_account.php')) ?>">← My account</a>
  <div class="section__head">
    <h1>My wishlist</h1>
    <span class="muted"><?= count($products) ?> saved item<?= count($products) === 1 ? '' : 's' ?></span>
  </div>
  <?php if (!$products): ?>
    <div class="empty">
      <h2>Nothing saved yet</h2>
      <p>Tap the heart on any product to keep it here for later. We’ll show you the latest price and stock.</p>
      <a class="btn" href="<?= e(url('views/all_products.php')) ?>">Browse products</a>
    </div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($products as $p) include __DIR__ . '/../layout/product_card.php'; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
