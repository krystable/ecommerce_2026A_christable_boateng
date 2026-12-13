<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/ServiceController.php';

require_login();

$order = get_order_ctr((int) ($_GET['order'] ?? 0), (int) current_customer_id());
if (!$order) {
    redirect('views/account/my_account.php');
}
$items = get_order_items_ctr((int) $order['order_id']);
$log   = get_order_status_log_ctr((int) $order['order_id']);
$logAt = [];
foreach ($log as $l) $logAt[$l['status']] = $l['changed_at'];
[$steps, $reached, $cancelled] = order_tracking($order);
$cod   = $order['payment_type'] === 'Cash on delivery';
$pickup = is_pickup($order);
$isNew = strtotime($order['order_date']) > time() - 600;
$installable = installable_items_ctr($items);

$pageTitle = 'Order ' . $order['invoice_no'];
include __DIR__ . '/layout/header.php';
?>

<div class="container page narrow">
  <?php if ($isNew): ?>
    <ol class="steps" aria-label="Checkout progress">
      <li class="is-done">Cart</li><li class="is-done">Delivery</li><li class="is-done">Payment</li><li class="is-current">Done</li>
    </ol>
  <?php else: ?>
    <a class="back-link" href="<?= e(url('views/account/my_account.php')) ?>">← My orders</a>
  <?php endif; ?>

  <div class="panel result result--ok">
    <?php if ($isNew): ?>
      <div class="result__icon" aria-hidden="true">✓</div>
      <h1>Thank you, <?= e(explode(' ', $order['customer_name'])[0]) ?>!</h1>
      <?php if ($pickup): ?>
        <p><?= $cod
            ? 'Your order is confirmed. Pay ' . e(money($order['order_amount'])) . ' when you collect it (cash, MoMo or card).'
            : 'Your payment was successful and your order is confirmed.' ?> We’ll call <?= e($order['shipping_phone']) ?> when it is ready to collect at the <?= e($order['shipping_address']) ?>.</p>
      <?php else: ?>
        <p><?= $cod
            ? 'Your order is confirmed. Please have ' . e(money($order['order_amount'])) . ' ready for the rider (cash or MoMo).'
            : 'Your payment was successful and your order is confirmed.' ?> We’ll call <?= e($order['shipping_phone']) ?> before delivery.</p>
      <?php endif; ?>
    <?php else: ?>
      <h1>Order <?= e($order['invoice_no']) ?></h1>
    <?php endif; ?>

    <h2 class="track__title">Track your order</h2>
    <?php if ($cancelled): ?>
      <p class="notice">This order was cancelled<?= isset($logAt['Cancelled']) ? ' on ' . e(date('j M Y', strtotime($logAt['Cancelled']))) : '' ?>. Contact us if you have questions.</p>
    <?php else: ?>
      <ol class="track" aria-label="Order progress">
        <?php foreach ($steps as $i => $step): ?>
          <li class="<?= $i < $reached ? 'is-done' : ($i === $reached ? 'is-current' : '') ?>">
            <span class="track__dot" aria-hidden="true"></span>
            <strong><?= e(order_status_label($step, $order)) ?></strong>
            <small><?= isset($logAt[$step]) ? e(date('j M, g:ia', strtotime($logAt[$step]))) : ($i <= $reached ? '' : 'Pending') ?></small>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>

    <dl class="receipt">
      <div><dt>Invoice</dt><dd><?= e($order['invoice_no']) ?></dd></div>
      <div><dt>Date</dt><dd><?= e(date('j M Y, g:ia', strtotime($order['order_date']))) ?></dd></div>
      <div><dt>Payment</dt><dd><?= e($order['payment_method'] ?? ($cod ? ($pickup ? 'Pay at pickup' : 'Cash on delivery (due on arrival)') : '—')) ?></dd></div>
      <?php if (!empty($order['transaction_ref'])): ?><div><dt>Reference</dt><dd><code><?= e($order['transaction_ref']) ?></code></dd></div><?php endif; ?>
      <div><dt><?= $pickup ? 'Pick up at' : 'Deliver to' ?></dt><dd><?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?>, <?= e($order['shipping_region']) ?></dd></div>
    </dl>

    <table class="table">
      <thead><tr><th>Item</th><th>Qty</th><th class="num">Total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $i): ?>
          <tr><td><a href="<?= e(url('views/single_product.php', ['id' => $i['product_id']])) ?>"><?= e($i['product_title']) ?></a></td><td><?= (int) $i['qty'] ?></td><td class="num"><?= e(money($i['line_total'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="2"><?= $pickup ? 'Pickup' : 'Delivery' ?></td><td class="num"><?= (float) $order['delivery_fee'] > 0 ? e(money($order['delivery_fee'])) : 'FREE' ?></td></tr>
        <tr><th colspan="2"><?= $cod && empty($order['payment_method']) ? ($pickup ? 'Total due at pickup' : 'Total due on delivery') : 'Total paid' ?></th><th class="num"><?= e(money($order['order_amount'])) ?></th></tr>
      </tfoot>
    </table>

    <?php if (!$cancelled): ?>
      <div class="after-sales">
        <a class="after-sales__item" href="<?= e(url('views/account/service.php', ['order' => $order['order_id']])) ?>#warranty">
          <strong>Register your warranty</strong><span>2 years of Hisense Ghana cover. Have the serial number from the box ready.</span>
        </a>
        <?php if ($installable): ?>
          <a class="after-sales__item" href="<?= e(url('views/account/service.php', ['order' => $order['order_id']])) ?>#installation">
            <strong>Book installation</strong><span>A Hisense technician sets up your <?= e(count($installable) === 1 ? $installable[0]['product_title'] : count($installable) . ' items') ?>.</span>
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="btn-row center">
      <a class="btn" href="<?= e(url('views/invoice.php', ['order' => $order['order_id']])) ?>">Download invoice</a>
      <a class="btn btn--ghost" href="<?= e(url('views/account/my_account.php')) ?>">View my orders</a>
      <a class="btn btn--ghost" href="<?= e(url('views/all_products.php')) ?>">Continue shopping</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
