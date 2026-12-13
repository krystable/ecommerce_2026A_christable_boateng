<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_login();

$basket   = checkout_basket_ctr();
$items    = $basket['items'];
$shipping = $_SESSION['shipping'] ?? null;
if (!$items)    { flash('info', 'Your cart is empty.'); redirect('views/cart.php'); }
if (!$shipping || ($shipping['method'] ?? 'delivery') !== fulfilment()) { redirect('views/checkout.php'); }
$pickup = fulfilment() === 'pickup';

$totals   = $basket['totals'];
$live     = paystack_enabled();
$codBlock = cod_unavailable_reason($totals, $shipping);
if ($live) {
    $_SESSION['pay_ref'] = 'HSG-' . time() . '-' . bin2hex(random_bytes(4));
}

$pageTitle = 'Payment';
include __DIR__ . '/layout/header.php';
?>

<div class="container page">
  <ol class="steps" aria-label="Checkout progress">
    <li class="is-done">Cart</li><li class="is-done">Delivery</li><li class="is-current">Payment</li><li>Done</li>
  </ol>

  <div class="cart-layout">
    <section class="panel">
      <h1>Payment</h1>
      <p class="muted">Amount due: <strong class="big"><?= e(money($totals['total'])) ?></strong></p>

      <?php if ($live): ?>
        <button class="btn btn--large btn--block" type="button" id="paystack-btn"
                data-key="<?= e(PAYSTACK_PUBLIC_KEY) ?>"
                data-email="<?= e(paystack_email($_SESSION['customer_email'])) ?>"
                data-amount="<?= (int) round($totals['total'] * 100) ?>"
                data-ref="<?= e($_SESSION['pay_ref']) ?>"
                data-callback="<?= e(url('actions/process_payment_action.php')) ?>">
          Pay <?= e(money($totals['total'])) ?> now
        </button>
        <p class="muted small center">🔒 Payments are processed by Paystack. We never see your card or PIN.</p>
        <script src="https://js.paystack.co/v2/inline.js" defer></script>
        <script>
          document.addEventListener('DOMContentLoaded', function () {
            var btn = document.getElementById('paystack-btn');
            btn.addEventListener('click', function () {
              var popup = new PaystackPop();
              popup.newTransaction({
                key: btn.dataset.key,
                email: btn.dataset.email,
                amount: parseInt(btn.dataset.amount, 10),
                currency: 'GHS',
                reference: btn.dataset.ref,
                channels: ['mobile_money', 'card'],
                onSuccess: function (tx) {
                  window.location = btn.dataset.callback + '?reference=' + encodeURIComponent(tx.reference);
                },
                onCancel: function () { window.HS && HS.toast('Payment cancelled — you have not been charged.', 'info'); }
              });
            });
          });
        </script>
      <?php else: ?>
        <div class="notice">
          <strong>Test mode.</strong> No Paystack keys are configured in <code>core/config.local.php</code>, so this simulated gateway is used. No real money moves.
        </div>
        <form method="post" action="<?= e(url('actions/process_payment_action.php')) ?>" class="form" data-validate novalidate>
          <?= csrf_field() ?>
          <fieldset class="pay-methods">
            <legend>Choose a payment method</legend>
            <label class="pay-method"><input type="radio" name="method" value="mtn" checked> <span><strong>MTN MoMo</strong><small>Approve on your phone</small></span></label>
            <label class="pay-method"><input type="radio" name="method" value="telecel"> <span><strong>Telecel Cash</strong><small>Approve on your phone</small></span></label>
            <label class="pay-method"><input type="radio" name="method" value="at"> <span><strong>AT Money</strong><small>Approve on your phone</small></span></label>
            <label class="pay-method"><input type="radio" name="method" value="card"> <span><strong>Visa / Mastercard</strong><small>Test card — no details needed</small></span></label>
          </fieldset>
          <div class="field" data-momo-field>
            <label for="momo_number">Mobile money number</label>
            <input id="momo_number" name="momo_number" type="tel" data-rule="phone" value="<?= e($shipping['phone']) ?>" placeholder="024 412 3456">
            <small class="field__error"></small>
          </div>
          <div class="btn-row">
            <button class="btn btn--large" type="submit" name="outcome" value="approve">Pay <?= e(money($totals['total'])) ?></button>
            <button class="btn btn--large btn--ghost" type="submit" name="outcome" value="decline" formnovalidate data-skip-validate>Simulate declined payment</button>
          </div>
        </form>
      <?php endif; ?>

      <div class="cod-box">
        <h2><?= $pickup ? 'Or pay at pickup' : 'Or pay cash on delivery' ?></h2>
        <?php if ($codBlock): ?>
          <p class="muted"><?= e($codBlock) ?></p>
        <?php elseif ($pickup): ?>
          <p>Pay <strong><?= e(money($totals['total'])) ?></strong> in cash, by MoMo or card when you collect your order at the <?= e($shipping['address']) ?>.</p>
          <form method="post" action="<?= e(url('actions/place_cod_order_action.php')) ?>" data-confirm="Place this order and pay <?= e(money($totals['total'])) ?> at pickup?">
            <?= csrf_field() ?>
            <button class="btn btn--large btn--outline btn--block" type="submit">Place order, pay at pickup</button>
          </form>
        <?php else: ?>
          <p>Pay the rider <strong><?= e(money($totals['total'])) ?></strong> in cash or by MoMo when your order arrives. We call to confirm before dispatch.</p>
          <form method="post" action="<?= e(url('actions/place_cod_order_action.php')) ?>" data-confirm="Place this order and pay <?= e(money($totals['total'])) ?> on delivery?">
            <?= csrf_field() ?>
            <button class="btn btn--large btn--outline btn--block" type="submit">Place order, pay on delivery</button>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <aside class="summary">
      <h2><?= $pickup ? 'Pick up at' : 'Deliver to' ?></h2>
      <address class="ship-to">
        <?php if ($pickup): ?>
          <strong><?= e($shipping['address']) ?></strong><br>
          <?= e($shipping['city']) ?>, <?= e($shipping['region']) ?><br>
          Collected by <?= e($shipping['name']) ?> · <?= e($shipping['phone']) ?>
        <?php else: ?>
          <strong><?= e($shipping['name']) ?></strong><br>
          <?= e($shipping['address']) ?><br>
          <?= e($shipping['city']) ?>, <?= e($shipping['region']) ?><br>
          <?= e($shipping['phone']) ?>
        <?php endif; ?>
      </address>
      <a class="back-link" href="<?= e(url('views/checkout.php')) ?>">Change</a>
      <dl>
        <div><dt>Items (<?= (int) $totals['count'] ?>)</dt><dd><?= e(money($totals['subtotal'])) ?></dd></div>
        <div><dt><?= $pickup ? 'Pickup' : 'Delivery' ?></dt><dd><?= $totals['delivery'] > 0 ? e(money($totals['delivery'])) : 'FREE' ?></dd></div>
        <div class="summary__total"><dt>Total</dt><dd><?= e(money($totals['total'])) ?></dd></div>
      </dl>
    </aside>
  </div>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
