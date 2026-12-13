<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_admin();

$orders  = get_all_orders_ctr();
$summary = sales_summary_ctr();
$customerCount = count_customers_ctr();

$pageTitle = 'Admin · Orders';
$adminTitle = 'Orders';
$adminTab  = 'orders';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <div class="stats">
    <div class="stat"><span>Revenue</span><strong><?= e(money($summary['revenue'])) ?></strong></div>
    <div class="stat"><span>Orders</span><strong><?= (int) $summary['orders'] ?></strong></div>
    <div class="stat"><span>Customers</span><strong><?= (int) $customerCount ?></strong></div>
  </div>

  <div class="panel">
    <h2>Recent orders</h2>
    <p class="muted small">Cash-on-delivery and pay-at-pickup orders start as <strong>Confirmed</strong>. Marking one <strong>Delivered</strong> records the payment. For pickup orders, customers see <strong>Out for delivery</strong> as "Ready for pickup" and <strong>Delivered</strong> as "Collected".</p>
    <?php if (!$orders): ?>
      <p class="muted">No orders yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Deliver to</th><th class="num">Items</th><th class="num">Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td data-label="Invoice"><span class="cell-stack"><strong><?= e($o['invoice_no']) ?></strong><a class="small" href="<?= e(url('views/invoice.php', ['order' => $o['order_id']])) ?>" target="_blank" rel="noopener">Invoice ↗</a></span></td>
                <td data-label="Date"><?= e(date('j M Y, H:i', strtotime($o['order_date']))) ?></td>
                <td data-label="Customer"><?= e($o['customer_name']) ?><br><small class="muted"><?= e($o['customer_email']) ?></small></td>
                <td data-label="Deliver to"><?php if (is_pickup($o)): ?><span class="tag tag--accent">Pickup</span> <?php endif; ?><?= e($o['shipping_name']) ?> · <?= e($o['shipping_phone']) ?><br><small class="muted"><?= e($o['shipping_address']) ?>, <?= e($o['shipping_city']) ?>, <?= e($o['shipping_region']) ?></small></td>
                <td data-label="Items" class="num"><?= (int) $o['item_count'] ?></td>
                <td data-label="Amount" class="num"><span class="cell-stack"><?= e(money($o['order_amount'])) ?><span class="muted small"><?= $o['payment_type'] === 'Cash on delivery' ? (is_pickup($o) ? 'Pay at pickup' : 'Cash on delivery') : 'Paid online' ?><?= $o['quote_id'] ? ' · quote' : '' ?></span></span></td>
                <td data-label="Status">
                  <form method="post" action="<?= e(url('actions/update_order_status_action.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
                    <label class="sr-only" for="status-<?= (int) $o['order_id'] ?>">Status</label>
                    <select id="status-<?= (int) $o['order_id'] ?>" name="order_status" data-autosubmit>
                      <?php foreach (order_statuses() as $s): ?>
                        <option <?= $o['order_status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn btn--small" type="submit">Save</button></noscript>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
