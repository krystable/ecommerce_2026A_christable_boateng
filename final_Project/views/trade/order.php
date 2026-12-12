<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/TradeController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_trade();

$cat = max(0, (int) ($_GET['cat'] ?? 0));
$q   = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$products = product_model()->get_products(['cat' => $cat, 'q' => $q], 'name', 500, 0);
$groups = [];
foreach ($products as $p) $groups[$p['cat_name']][] = $p;
$categories = get_all_categories_ctr();

$pageTitle = 'Trade · Bulk order';
$tradeTab = 'order';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/nav.php'; ?>

  <form class="admin-filters" method="get">
    <label class="sr-only" for="bq">Search</label>
    <input id="bq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search model or keyword">
    <label class="sr-only" for="bcat">Category</label>
    <select id="bcat" name="cat" data-autosubmit>
      <option value="0">All categories</option>
      <?php foreach ($categories as $c): ?><option value="<?= (int) $c['cat_id'] ?>" <?= $cat === (int) $c['cat_id'] ? 'selected' : '' ?>><?= e($c['cat_name']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn--small btn--outline" type="submit">Filter</button>
  </form>

  <form method="post" action="<?= e(url('actions/bulk_order_action.php')) ?>" data-bulk-order>
    <?= csrf_field() ?>
    <?php if (!$groups): ?>
      <div class="empty"><p>No products match.</p></div>
    <?php endif; ?>
    <?php foreach ($groups as $catName => $rows): ?>
      <div class="panel bulk-group">
        <h2><?= e($catName) ?></h2>
        <div class="table-wrap">
          <table class="table bulk-table">
            <thead><tr><th>Product</th><th class="num">In stock</th><th class="num">Unit price</th><th class="num">Quantity</th><th class="num">Line total</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $p): $stock = (int) $p['product_stock']; ?>
                <tr data-bulk-row data-price="<?= e((string) $p['product_price']) ?>">
                  <td>
                    <div class="bulk-item">
                      <img src="<?= e(image_url($p['product_image'])) ?>" alt="" width="44" height="44" loading="lazy">
                      <span><a href="<?= e(url('views/single_product.php', ['id' => $p['product_id']])) ?>" target="_blank" rel="noopener"><?= e($p['product_title']) ?></a><small class="muted">HSG-<?= str_pad((string) $p['product_id'], 5, '0', STR_PAD_LEFT) ?></small></span>
                    </div>
                  </td>
                  <td class="num"><span class="<?= $stock > 5 ? '' : 'stock--low' ?>"><?= $stock ?></span></td>
                  <td class="num"><?= e(money($p['product_price'])) ?></td>
                  <td class="num">
                    <label class="sr-only" for="q<?= (int) $p['product_id'] ?>">Quantity of <?= e($p['product_title']) ?></label>
                    <input class="bulk-qty" id="q<?= (int) $p['product_id'] ?>" type="number" name="qty[<?= (int) $p['product_id'] ?>]" min="0" max="<?= BULK_MAX_QTY ?>" step="1" inputmode="numeric" placeholder="0">
                  </td>
                  <td class="num" data-line>—</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="bulk-footer">
      <div class="bulk-footer__totals">
        <span><strong data-bulk-lines>0</strong> products · <strong data-bulk-units>0</strong> units</span>
        <span>Store price total <strong data-bulk-total><?= e(money(0)) ?></strong></span>
      </div>
      <div class="field bulk-footer__note">
        <label class="sr-only" for="note">Note for a quote</label>
        <input id="note" name="note" maxlength="1000" placeholder="Note for a quote (delivery site, deadline…)">
      </div>
      <div class="btn-row">
        <button class="btn" type="submit" name="op" value="cart" data-bulk-submit disabled>Add all to cart</button>
        <button class="btn btn--dark" type="submit" name="op" value="quote" data-bulk-submit disabled>Request a quote</button>
      </div>
      <p class="muted small">Add to cart to buy now at store prices, or request a quote for volume pricing. Quantities above stock can be quoted.</p>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
