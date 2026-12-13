<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

unset($_SESSION['checkout_quote']);
$items  = get_cart_ctr();
$totals = cart_totals_ctr();
$pickup = fulfilment() === 'pickup';

$pageTitle = 'Your cart';
include __DIR__ . '/layout/header.php';
?>

<div class="container page">
  <h1>Your cart</h1>

  <?php if (!$items): ?>
    <div class="empty">
      <h2>Your cart is empty</h2>
      <p>Find something you love — from 4K TVs to inverter ACs.</p>
      <a class="btn" href="<?= e(url('views/all_products.php')) ?>">Start shopping</a>
    </div>
  <?php else: ?>
    <div class="cart-layout" data-cart>
      <div class="cart-items">
        <?php foreach ($items as $item): ?>
          <div class="cart-item" data-cart-item="<?= (int) $item['product_id'] ?>">
            <a href="<?= e(url('views/single_product.php', ['id' => $item['product_id']])) ?>" class="cart-item__img">
              <img src="<?= e(image_url($item['product_image'])) ?>" alt="">
            </a>
            <div class="cart-item__info">
              <p class="card__meta"><?= e($item['brand_name']) ?></p>
              <a class="cart-item__title" href="<?= e(url('views/single_product.php', ['id' => $item['product_id']])) ?>"><?= e($item['product_title']) ?></a>
              <p class="muted"><?= e(money($item['product_price'])) ?> each<?php if (!empty($item['product_old_price'])): ?> <s class="small"><?= e(money($item['product_old_price'])) ?></s><?php endif; ?></p>
              <?php if ((int) $item['qty'] > (int) $item['product_stock']): ?>
                <p class="stock stock--low">Only <?= (int) $item['product_stock'] ?> left — please reduce the quantity.</p>
              <?php endif; ?>
            </div>

            <form class="cart-item__qty" method="post" action="<?= e(url('actions/update_qty_action.php')) ?>" data-update-qty>
              <?= csrf_field() ?>
              <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
              <div class="qty-stepper" data-qty-stepper>
                <button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
                <label class="sr-only" for="qty-<?= (int) $item['product_id'] ?>">Quantity</label>
                <input id="qty-<?= (int) $item['product_id'] ?>" type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= max(1, min(99, (int) $item['product_stock'])) ?>" inputmode="numeric">
                <button type="button" data-step="1" aria-label="Increase quantity">+</button>
              </div>
              <noscript><button class="btn btn--small" type="submit">Update</button></noscript>
            </form>

            <p class="cart-item__total" data-line-total><?= e(money($item['line_total'])) ?></p>

            <form method="post" action="<?= e(url('actions/remove_from_cart_action.php')) ?>" data-remove-item>
              <?= csrf_field() ?>
              <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
              <button class="link-btn" type="submit" aria-label="Remove <?= e($item['product_title']) ?>">Remove</button>
            </form>
          </div>
        <?php endforeach; ?>
        <a class="back-link" href="<?= e(url('views/all_products.php')) ?>">← Continue shopping</a>
      </div>

      <aside class="summary">
        <h2>Order summary</h2>
        <?php $doorFee = delivery_fee($totals['subtotal']); ?>
        <form class="fulfil" method="post" action="<?= e(url('actions/set_fulfilment_action.php')) ?>">
          <?= csrf_field() ?>
          <fieldset>
            <legend>How would you like to get your order?</legend>
            <label class="fulfil__opt">
              <input type="radio" name="fulfilment" value="delivery" <?= $pickup ? '' : 'checked' ?> data-autosubmit>
              <span class="fulfil__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg>
              </span>
              <span class="fulfil__text"><strong>Home delivery</strong><small>1–5 days, all 16 regions</small></span>
              <span class="fulfil__price"><?= $doorFee > 0 ? e(money($doorFee)) : 'FREE' ?></span>
            </label>
            <label class="fulfil__opt">
              <input type="radio" name="fulfilment" value="pickup" <?= $pickup ? 'checked' : '' ?> data-autosubmit>
              <span class="fulfil__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18"/><path d="M9 20v-6h6v6"/></svg>
              </span>
              <span class="fulfil__text"><strong>Showroom pickup</strong><small>Accra or Kumasi showroom</small></span>
              <span class="fulfil__price">FREE</span>
            </label>
          </fieldset>
          <noscript><button class="btn btn--small" type="submit">Update</button></noscript>
        </form>
        <dl>
          <div><dt>Subtotal</dt><dd data-subtotal><?= e(money($totals['subtotal'])) ?></dd></div>
          <div><dt><?= $pickup ? 'Pickup' : 'Delivery' ?></dt><dd data-delivery><?= $totals['delivery'] > 0 ? e(money($totals['delivery'])) : 'FREE' ?></dd></div>
          <div class="summary__total"><dt>Total</dt><dd data-total><?= e(money($totals['total'])) ?></dd></div>
        </dl>
        <?php if (!$pickup && $totals['delivery'] > 0): ?>
          <p class="muted small">Add <?= e(money(FREE_DELIVERY_THRESHOLD - $totals['subtotal'])) ?> more for free delivery.</p>
        <?php endif; ?>
        <a class="btn btn--large btn--block" href="<?= e(url('views/checkout.php')) ?>">Proceed to checkout</a>
        <p class="muted small center">🔒 Secure checkout · MoMo &amp; card</p>
      </aside>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
