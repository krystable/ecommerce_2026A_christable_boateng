<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();

$basket = checkout_basket_ctr();
$items  = $basket['items'];
$quote  = $basket['quote'];
if (!$items) {
    flash('info', 'Your cart is empty.');
    redirect('views/cart.php');
}
foreach ($items as $i) {
    if ((int) $i['qty'] > (int) $i['product_stock']) {
        flash('error', '“' . $i['product_title'] . '” only has ' . $i['product_stock'] . ' in stock. Please update your cart.');
        redirect('views/cart.php');
    }
}
$totals   = $basket['totals'];
$pickup   = fulfilment() === 'pickup';
$customer = get_customer_ctr((int) current_customer_id());
$saved    = $_SESSION['shipping'] ?? [];
$val = fn(string $k, string $fallback) => $_SESSION['old'][$k] ?? ($saved[str_replace('shipping_', '', $k)] ?? $fallback);

$pageTitle = 'Checkout';
include __DIR__ . '/layout/header.php';
?>

<div class="container page">
  <ol class="steps" aria-label="Checkout progress">
    <li class="is-done">Cart</li><li class="is-current">Delivery</li><li>Payment</li><li>Done</li>
  </ol>

  <div class="cart-layout">
    <form class="panel form" method="post" action="<?= e(url('actions/checkout_action.php')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <h1><?= $pickup ? 'Pickup details' : 'Delivery details' ?></h1>
      <p class="muted small"><?= $pickup ? 'You chose to pick up your order from a showroom.' : 'You chose delivery to your door.' ?> <a href="<?= e(url('views/cart.php')) ?>">Change</a></p>
      <?php if ($quote): ?>
        <p class="notice">You are ordering trade quote <strong><?= e($quote['quote_no']) ?></strong> at the quoted prices. <a href="<?= e(url('views/cart.php')) ?>">Check out my cart instead</a></p>
      <?php endif; ?>

      <div class="field">
        <label for="shipping_name"><?= $pickup ? 'Name of the person collecting' : 'Recipient name' ?></label>
        <input id="shipping_name" name="shipping_name" required data-rule="name" value="<?= e($val('shipping_name', $customer['customer_name'])) ?>" autocomplete="name">
        <small class="field__error"></small>
      </div>
      <div class="field">
        <label for="shipping_phone">Phone number</label>
        <input id="shipping_phone" name="shipping_phone" type="tel" required data-rule="phone" value="<?= e($val('shipping_phone', $customer['customer_contact'])) ?>" placeholder="024 412 3456" autocomplete="tel">
        <small class="field__error"></small>
      </div>
      <?php if ($pickup): ?>
      <div class="field">
        <label for="pickup_location">Showroom</label>
        <select id="pickup_location" name="pickup_location" required data-rule="required">
          <option value="">Choose a showroom…</option>
          <?php $selLoc = $_SESSION['old']['pickup_location'] ?? (($saved['method'] ?? '') === 'pickup' ? $saved['address'] : ''); foreach (array_keys(PICKUP_LOCATIONS) as $loc): ?>
            <option <?= $selLoc === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
          <?php endforeach; ?>
        </select>
        <small class="field__hint">We'll call you when your order is ready to collect. Bring the invoice number.</small>
        <small class="field__error"></small>
      </div>
      <?php else: ?>
      <div class="field">
        <label for="shipping_address">Address or GhanaPost GPS</label>
        <input id="shipping_address" name="shipping_address" required data-rule="address" value="<?= e($val('shipping_address', '')) ?>" placeholder="e.g. GA-123-4567, House 12, Oak Street" autocomplete="street-address">
        <small class="field__error"></small>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="shipping_city">City / Town</label>
          <input id="shipping_city" name="shipping_city" required data-rule="place" value="<?= e($val('shipping_city', $customer['customer_city'])) ?>" autocomplete="address-level2">
          <small class="field__error"></small>
        </div>
        <div class="field">
          <label for="shipping_region">Region</label>
          <select id="shipping_region" name="shipping_region" required data-rule="required">
            <option value="">Choose region…</option>
            <?php $selRegion = $val('shipping_region', ''); foreach (ghana_regions() as $r): ?>
              <option <?= $selRegion === $r ? 'selected' : '' ?>><?= e($r) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="field__error"></small>
        </div>
      </div>
      <?php endif; ?>
      <button class="btn btn--large btn--block" type="submit">Continue to payment</button>
    </form>

    <aside class="summary">
      <h2>Your order (<?= (int) $totals['count'] ?> item<?= $totals['count'] === 1 ? '' : 's' ?>)</h2>
      <ul class="mini-items">
        <?php foreach ($items as $i): ?>
          <li>
            <img src="<?= e(image_url($i['product_image'])) ?>" alt="">
            <span><?= e($i['product_title']) ?> <small class="muted">× <?= (int) $i['qty'] ?></small></span>
            <strong><?= e(money($i['line_total'])) ?></strong>
          </li>
        <?php endforeach; ?>
      </ul>
      <dl>
        <div><dt>Subtotal</dt><dd><?= e(money($totals['subtotal'])) ?></dd></div>
        <div><dt><?= $pickup ? 'Pickup' : 'Delivery' ?></dt><dd><?= $totals['delivery'] > 0 ? e(money($totals['delivery'])) : 'FREE' ?></dd></div>
        <div class="summary__total"><dt>Total</dt><dd><?= e(money($totals['total'])) ?></dd></div>
      </dl>
      <?php if ($quote): ?>
        <a class="back-link" href="<?= e(url('views/trade/quote.php', ['id' => $quote['quote_id']])) ?>">← Back to quote</a>
      <?php else: ?>
        <a class="back-link" href="<?= e(url('views/cart.php')) ?>">← Edit cart</a>
      <?php endif; ?>
    </aside>
  </div>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
