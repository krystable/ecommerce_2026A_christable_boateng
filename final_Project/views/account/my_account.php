<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

require_login();

$customer = get_customer_ctr((int) current_customer_id());
if (!$customer) {
    redirect('logout.php');
}
$orders = get_customer_orders_ctr((int) $customer['customer_id']);

$pageTitle = 'My account';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page">
  <div class="account">
    <aside class="panel account__profile">
      <img class="avatar" src="<?= e(image_url($customer['customer_image'], 'images/customers/default.svg')) ?>" alt="">
      <h1><?= e($customer['customer_name']) ?></h1>
      <p class="muted"><?= e($customer['customer_email']) ?></p>
      <ul class="plain">
        <li>📞 <?= e($customer['customer_contact']) ?></li>
        <li>📍 <?= e($customer['customer_city']) ?>, <?= e($customer['customer_country']) ?></li>
        <li>🗓️ Member since <?= e(date('M Y', strtotime($customer['created_at']))) ?></li>
      </ul>
      <nav class="account__nav">
        <a class="btn btn--block" href="<?= e(url('views/account/edit_account.php')) ?>">Edit profile</a>
        <a class="btn btn--block btn--ghost" href="<?= e(url('views/account/wishlist.php')) ?>">Wishlist</a>
        <a class="btn btn--block btn--ghost" href="<?= e(url('views/account/service.php')) ?>">Warranty &amp; installation</a>
        <a class="btn btn--block btn--ghost" href="<?= e(url('views/trade/index.php')) ?>">Trade portal</a>
        <a class="btn btn--block btn--ghost" href="<?= e(url('views/account/change_pass.php')) ?>">Change password</a>
        <a class="btn btn--block btn--ghost" href="<?= e(url('logout.php')) ?>">Log out</a>
        <?php if (!is_admin()): ?>
          <a class="link-btn danger" href="<?= e(url('views/account/delete_account.php')) ?>">Delete account</a>
        <?php endif; ?>
      </nav>
    </aside>

    <section class="account__orders">
      <h2>My orders</h2>
      <?php if (!$orders): ?>
        <div class="empty">
          <p>You haven’t placed any orders yet.</p>
          <a class="btn" href="<?= e(url('views/all_products.php')) ?>">Start shopping</a>
        </div>
      <?php else: ?>
        <?php foreach ($orders as $o): $orderItems = get_order_items_ctr((int) $o['order_id']); ?>
          <details class="order">
            <summary>
              <span><strong><?= e($o['invoice_no']) ?></strong><small class="muted"><?= e(date('j M Y', strtotime($o['order_date']))) ?> · <?= (int) $o['item_count'] ?> item<?= (int) $o['item_count'] === 1 ? '' : 's' ?></small></span>
              <span class="<?= e(status_class($o['order_status'])) ?>"><?= e(order_status_label($o['order_status'], $o)) ?></span>
              <strong><?= e(money($o['order_amount'])) ?></strong>
            </summary>
            <table class="table">
              <tbody>
                <?php foreach ($orderItems as $i): ?>
                  <tr>
                    <td><a href="<?= e(url('views/single_product.php', ['id' => $i['product_id']])) ?>"><?= e($i['product_title']) ?></a></td>
                    <td>× <?= (int) $i['qty'] ?></td>
                    <td class="num"><?= e(money($i['line_total'])) ?></td>
                  </tr>
                <?php endforeach; ?>
                <tr><td colspan="2" class="muted"><?= is_pickup($o) ? 'Pickup at ' . e($o['shipping_address']) : 'Delivery to ' . e($o['shipping_city']) . ', ' . e($o['shipping_region']) ?></td><td class="num"><?= (float) $o['delivery_fee'] > 0 ? e(money($o['delivery_fee'])) : 'FREE' ?></td></tr>
              </tbody>
            </table>
            <div class="btn-row">
              <a class="btn btn--small" href="<?= e(url('views/payment_success.php', ['order' => $o['order_id']])) ?>">Track order</a>
              <a class="btn btn--small btn--outline" href="<?= e(url('views/invoice.php', ['order' => $o['order_id']])) ?>">Invoice</a>
              <?php if ($o['order_status'] !== 'Cancelled'): ?>
                <a class="btn btn--small btn--ghost" href="<?= e(url('views/account/service.php', ['order' => $o['order_id']])) ?>">Warranty &amp; installation</a>
              <?php endif; ?>
            </div>
          </details>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
