<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_login();

$orderId = (int) ($_GET['order'] ?? 0);
$order = is_admin() ? get_order_ctr($orderId) : get_order_ctr($orderId, (int) current_customer_id());
if (!$order) {
    flash('error', 'Invoice not found.');
    redirect('views/account/my_account.php');
}
$items = get_order_items_ctr($orderId);
$trade = get_trade_account_ctr((int) $order['customer_id']);
$trade = $trade && $trade['status'] === 'Approved' ? $trade : null;
$paid  = !empty($order['payment_method']);
$pickup = is_pickup($order);
$subtotal = (float) $order['order_amount'] - (float) $order['delivery_fee'];

$docTitle = 'Invoice ' . $order['invoice_no'];
include __DIR__ . '/layout/print_head.php';
?>
<main class="doc">
  <header class="doc__head">
    <div>
      <img src="<?= e(url('images/logo.png')) ?>" alt="Hisense" width="150" height="25">
      <p>Hisense Ghana Online Store<br>Spintex Road, Accra · 0302 000 000<br>care@hisense-ghana.test</p>
    </div>
    <div class="doc__meta">
      <h1><?= $order['quote_id'] ? 'Tax invoice' : 'Invoice' ?></h1>
      <dl>
        <div><dt>Invoice no.</dt><dd><?= e($order['invoice_no']) ?></dd></div>
        <div><dt>Date</dt><dd><?= e(date('j M Y', strtotime($order['order_date']))) ?></dd></div>
        <div><dt>Status</dt><dd><?= e(order_status_label($order['order_status'], $order)) ?></dd></div>
        <div><dt>Payment</dt><dd><?= $paid ? 'Paid · ' . e($order['payment_method']) : ($pickup ? 'Due at pickup' : 'Due on delivery (cash or MoMo)') ?></dd></div>
      </dl>
    </div>
  </header>

  <section class="doc__parties">
    <div>
      <h2>Bill to</h2>
      <?php if ($trade): ?>
        <p><strong><?= e($trade['business_name']) ?></strong><br><?= e($trade['business_address']) ?>, <?= e($trade['region']) ?><br>
        TIN <?= e($trade['tin']) ?> · Reg. <?= e($trade['registration_no']) ?><br>Attn: <?= e($order['customer_name']) ?> · <?= e($order['customer_email']) ?></p>
      <?php else: ?>
        <p><strong><?= e($order['customer_name']) ?></strong><br><?= e($order['customer_email']) ?></p>
      <?php endif; ?>
    </div>
    <div>
      <h2><?= $pickup ? 'Pick up at' : 'Deliver to' ?></h2>
      <p><strong><?= e($order['shipping_name']) ?></strong><br><?= e($order['shipping_address']) ?><br><?= e($order['shipping_city']) ?>, <?= e($order['shipping_region']) ?><br><?= e($order['shipping_phone']) ?></p>
    </div>
  </section>

  <table class="doc__table">
    <thead><tr><th>#</th><th>Item</th><th>SKU</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Amount</th></tr></thead>
    <tbody>
      <?php foreach ($items as $n => $i): ?>
        <tr>
          <td><?= $n + 1 ?></td>
          <td><?= e($i['product_title']) ?></td>
          <td>HSG-<?= str_pad((string) $i['product_id'], 5, '0', STR_PAD_LEFT) ?></td>
          <td class="num"><?= (int) $i['qty'] ?></td>
          <td class="num"><?= e(money($i['unit_price'])) ?></td>
          <td class="num"><?= e(money($i['line_total'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="5">Subtotal</td><td class="num"><?= e(money($subtotal)) ?></td></tr>
      <tr><td colspan="5"><?= $pickup ? 'Pickup' : 'Delivery' ?></td><td class="num"><?= (float) $order['delivery_fee'] > 0 ? e(money($order['delivery_fee'])) : 'FREE' ?></td></tr>
      <tr class="doc__total"><th colspan="5"><?= $paid ? 'Total paid' : 'Total due' ?></th><th class="num"><?= e(money($order['order_amount'])) ?></th></tr>
    </tfoot>
  </table>

  <footer class="doc__foot">
    <p>Prices include VAT and levies where applicable. <?= $paid && $order['transaction_ref'] ? 'Payment reference: ' . e($order['transaction_ref']) . '.' : '' ?></p>
    <p>Every product carries a 2-year Hisense Ghana warranty. Register it under My account → Warranty &amp; installation.</p>
    <p class="muted">E-commerce course project: sample invoice, not a GRA VAT invoice.</p>
  </footer>
</main>
</body>
</html>
