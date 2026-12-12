<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$p = get_product_ctr((int) ($_GET['id'] ?? 0));
if (!$p) {
    http_response_code(404);
    redirect('views/all_products.php');
}
$specs = product_specs($p);

$docTitle = 'Spec sheet: ' . $p['product_title'];
include __DIR__ . '/layout/print_head.php';
?>
<main class="doc">
  <header class="doc__head">
    <div>
      <img src="<?= e(url('images/logo.png')) ?>" alt="Hisense" width="150" height="25">
      <p>Product specification sheet<br>Hisense Ghana · <?= e(date('j M Y')) ?></p>
    </div>
    <div class="doc__meta">
      <p class="doc__sku">SKU HSG-<?= str_pad((string) $p['product_id'], 5, '0', STR_PAD_LEFT) ?></p>
    </div>
  </header>

  <section class="spec-doc">
    <img src="<?= e(image_url($p['product_image'])) ?>" alt="<?= e($p['product_title']) ?>" width="320" height="320">
    <div>
      <p class="muted"><?= e($p['brand_name']) ?> · <?= e($p['cat_name']) ?></p>
      <h1><?= e($p['product_title']) ?></h1>
      <p><?= e($p['product_desc']) ?></p>
      <p class="spec-doc__price">Retail price: <strong><?= e(money($p['product_price'])) ?></strong></p>
    </div>
  </section>

  <table class="doc__table doc__table--specs">
    <tbody>
      <?php foreach ($specs as $label => $value): ?>
        <tr><th><?= is_int($label) ? 'Feature' : e($label) ?></th><td><?= e($value) ?></td></tr>
      <?php endforeach; ?>
      <tr><th>Brand</th><td><?= e($p['brand_name']) ?></td></tr>
      <tr><th>Warranty</th><td>2 years, Hisense Ghana</td></tr>
      <tr><th>Delivery</th><td>All 16 regions; free above <?= e(money(FREE_DELIVERY_THRESHOLD)) ?></td></tr>
    </tbody>
  </table>

  <footer class="doc__foot">
    <p>Specifications can change without notice. Trade customers: ask for a quote in the Trade portal.</p>
    <p class="muted">E-commerce course project. Product photo from hisense.com.gh; price is a sample figure.</p>
  </footer>
</main>
</body>
</html>
