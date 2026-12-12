<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/SeasonController.php';
require_once __DIR__ . '/../../controllers/ServiceController.php';
require_once __DIR__ . '/../../controllers/ReviewController.php';

require_admin();

$summary      = sales_summary_ctr();
$productCount = count_products_ctr();
$lowCount     = count_products_ctr(['stock_max' => LOW_STOCK_LEVEL]);
$customers    = count_customers_ctr();
$categoryList = get_all_categories_ctr();
$brandList    = get_all_brands_ctr();
$lowStock     = low_stock_products_ctr(6);
$recent       = get_all_orders_ctr(6);
$byCategory   = sales_by_category_ctr();
$byStatus     = orders_by_status_ctr();
$liveSeason   = get_live_season_ctr();
$onSaleCount  = count_products_ctr(['deals' => 1]);
$tradeCounts  = trade_account_counts_ctr();
$quoteCounts  = quote_counts_ctr();
$serviceCounts = service_counts_ctr();
$reviewSum    = review_summary_ctr();
$maxCatRevenue = $byCategory ? max(array_map(fn($r) => (float) $r['revenue'], $byCategory)) : 0;

$pageTitle    = 'Admin · Dashboard';
$adminTab     = 'dashboard';
$adminActions = '<a class="btn" href="' . e(url('views/admin/product.php', ['new' => 1])) . '">+ Add product</a>';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <div class="kpis">
    <a class="kpi" href="<?= e(url('views/admin/orders.php')) ?>">
      <span>Revenue</span><strong><?= e(money($summary['revenue'])) ?></strong><small>Excludes cancelled orders</small>
    </a>
    <a class="kpi" href="<?= e(url('views/admin/orders.php')) ?>">
      <span>Orders</span><strong><?= (int) $summary['orders'] ?></strong><small><?= (int) ($byStatus['Paid'] ?? 0) + (int) ($byStatus['Confirmed'] ?? 0) ?> waiting to be processed</small>
    </a>
    <a class="kpi" href="<?= e(url('views/admin/product.php')) ?>">
      <span>Products</span><strong><?= (int) $productCount ?></strong><small><?= count($categoryList) ?> categories · <?= count($brandList) ?> brands</small>
    </a>
    <a class="kpi <?= $lowCount ? 'kpi--warn' : '' ?>" href="<?= e(url('views/admin/product.php', ['low' => 1, 'sort' => 'stock'])) ?>">
      <span>Low stock</span><strong><?= (int) $lowCount ?></strong><small><?= LOW_STOCK_LEVEL ?> or fewer left</small>
    </a>
    <div class="kpi">
      <span>Customers</span><strong><?= (int) $customers ?></strong><small>Registered accounts</small>
    </div>
  </div>

  <div class="season-strip <?= $liveSeason ? 'is-live' : '' ?>">
    <?php if ($liveSeason): ?>
      <span class="season-pill is-live">Live</span>
      <p><strong><?= e($liveSeason['season_name']) ?></strong>: <?= (int) $liveSeason['discount_pct'] ?>% off <?= e(season_scope_label($liveSeason)) ?>,
        ends <?= e(date('j M, g:ia', strtotime($liveSeason['ends_at']))) ?>. <span class="muted"><?= (int) $onSaleCount ?> products on sale right now.</span></p>
    <?php else: ?>
      <span class="season-pill is-ended">Off</span>
      <p>No sales season is running. <span class="muted"><?= (int) $onSaleCount ?> products have their own discount.</span></p>
    <?php endif; ?>
    <a class="btn btn--small" href="<?= e(url('views/admin/seasons.php')) ?>">Manage seasons</a>
  </div>

  <div class="todo-strip">
    <a href="<?= e(url('views/admin/trade.php', ['status' => 'Pending'])) ?>" class="<?= !empty($tradeCounts['Pending']) ? 'has-items' : '' ?>"><strong><?= (int) ($tradeCounts['Pending'] ?? 0) ?></strong> trade applications</a>
    <a href="<?= e(url('views/admin/quotes.php', ['status' => 'Requested'])) ?>" class="<?= !empty($quoteCounts['Requested']) ? 'has-items' : '' ?>"><strong><?= (int) ($quoteCounts['Requested'] ?? 0) ?></strong> quotes to price</a>
    <a href="<?= e(url('views/admin/service.php')) ?>#installations" class="<?= !empty($serviceCounts['install_requested']) ? 'has-items' : '' ?>"><strong><?= (int) ($serviceCounts['install_requested'] ?? 0) ?></strong> installs to schedule</a>
    <a href="<?= e(url('views/admin/service.php')) ?>#warranties" class="<?= !empty($serviceCounts['warranty_pending']) ? 'has-items' : '' ?>"><strong><?= (int) ($serviceCounts['warranty_pending'] ?? 0) ?></strong> warranties to verify</a>
    <a href="<?= e(url('views/admin/reviews.php', ['low' => 1])) ?>" class="<?= !empty($reviewSum['low']) ? 'has-items' : '' ?>"><strong><?= (int) $reviewSum['low'] ?></strong> low ratings</a>
  </div>

  <div class="quick-actions">
    <a href="<?= e(url('views/admin/product.php', ['new' => 1])) ?>"><b>+</b> Add a product</a>
    <a href="<?= e(url('views/admin/category.php')) ?>"><b>+</b> Add a category</a>
    <a href="<?= e(url('views/admin/brand.php')) ?>"><b>+</b> Add a brand</a>
    <a href="<?= e(url('views/admin/seasons.php', ['new' => 1])) ?>"><b>+</b> Start a sales season</a>
    <a href="<?= e(url('views/admin/product.php')) ?>"><b>%</b> Discount products</a>
    <a href="<?= e(url('views/admin/orders.php')) ?>"><b>→</b> Manage orders</a>
  </div>

  <div class="admin-grid">
    <section class="panel">
      <div class="panel__head">
        <h2>Recent orders</h2>
        <a href="<?= e(url('views/admin/orders.php')) ?>">All orders →</a>
      </div>
      <?php if (!$recent): ?>
        <p class="muted">No orders yet. They will appear here as soon as a customer pays.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table table--cards">
            <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="num">Amount</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($recent as $o): ?>
                <tr>
                  <td data-label="Invoice"><strong><?= e($o['invoice_no']) ?></strong></td>
                  <td data-label="Customer"><?= e($o['customer_name']) ?></td>
                  <td data-label="Date"><?= e(date('j M, H:i', strtotime($o['order_date']))) ?></td>
                  <td data-label="Amount" class="num"><?= e(money($o['order_amount'])) ?></td>
                  <td data-label="Status"><span class="<?= e(status_class($o['order_status'])) ?>"><?= e($o['order_status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel__head">
        <h2>Running low</h2>
        <a href="<?= e(url('views/admin/product.php', ['low' => 1, 'sort' => 'stock'])) ?>">See all →</a>
      </div>
      <?php if (!$lowStock): ?>
        <p class="muted">Every product has more than <?= LOW_STOCK_LEVEL ?> in stock.</p>
      <?php else: ?>
        <ul class="mini-list">
          <?php foreach ($lowStock as $p): ?>
            <li>
              <img src="<?= e(image_url($p['product_image'])) ?>" alt="" width="44" height="44">
              <span><?= e($p['product_title']) ?><small><?= e($p['cat_name']) ?></small></span>
              <b class="<?= (int) $p['product_stock'] === 0 ? 'danger' : 'warn' ?>"><?= (int) $p['product_stock'] ?> left</b>
              <a class="btn btn--small btn--outline" href="<?= e(url('views/admin/product.php', ['edit' => $p['product_id']])) ?>">Restock</a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Sales by category</h2></div>
      <?php if (!$byCategory): ?>
        <p class="muted">No sales yet.</p>
      <?php else: ?>
        <ul class="bars">
          <?php foreach ($byCategory as $r): ?>
            <li>
              <span><?= e($r['cat_name']) ?> <small><?= (int) $r['units'] ?> sold</small></span>
              <span class="bars__track"><span style="width: <?= $maxCatRevenue > 0 ? round((float) $r['revenue'] / $maxCatRevenue * 100) : 0 ?>%"></span></span>
              <b><?= e(money($r['revenue'])) ?></b>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel__head">
        <h2>Catalogue</h2>
        <a href="<?= e(url('views/admin/category.php')) ?>">Manage →</a>
      </div>
      <ul class="mini-list mini-list--plain">
        <?php foreach ($categoryList as $c): ?>
          <li>
            <img src="<?= e(category_image($c['cat_name'])) ?>" alt="" width="44" height="44">
            <span><?= e($c['cat_name']) ?></span>
            <b><?= (int) $c['product_count'] ?></b>
            <a class="btn btn--small btn--outline" href="<?= e(url('views/admin/product.php', ['cat' => $c['cat_id']])) ?>">View</a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
