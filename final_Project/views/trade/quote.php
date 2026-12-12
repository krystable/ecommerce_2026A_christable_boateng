<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/TradeController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_trade();
$quote = get_quote_ctr((int) ($_GET['id'] ?? 0), (int) current_customer_id());
if (!$quote) {
    flash('error', 'Quote not found.');
    redirect('views/trade/quotes.php');
}
$items  = get_quote_items_ctr((int) $quote['quote_id']);
$status = quote_status($quote);
$priced = $quote['quoted_total'] !== null;
$saving = $priced ? (float) $quote['list_total'] - (float) $quote['quoted_total'] : 0;

$pageTitle = 'Quote ' . $quote['quote_no'];
$tradeTab = 'quotes';
$tradeTitle = 'Quote ' . $quote['quote_no'];
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/nav.php'; ?>
  <a class="back-link" href="<?= e(url('views/trade/quotes.php')) ?>">← All quotes</a>

  <div class="panel">
    <div class="panel__head">
      <h2><span class="<?= e(status_class($status)) ?>"><?= e($status) ?></span></h2>
      <span class="muted">Requested <?= e(date('j M Y, g:ia', strtotime($quote['created_at']))) ?></span>
    </div>

    <?php if ($status === 'Requested'): ?>
      <p class="notice">Our trade team is pricing this request. You’ll see the quoted prices here, usually within one working day.</p>
    <?php elseif ($status === 'Quoted'): ?>
      <p class="notice notice--ok">Prices below are valid until <strong><?= e(date('l j M Y', strtotime($quote['valid_until']))) ?></strong>. Order now to lock them in.</p>
    <?php elseif ($status === 'Expired'): ?>
      <p class="notice">This quote expired on <?= e(date('j M Y', strtotime($quote['valid_until']))) ?>. Request a new one from the bulk order page.</p>
    <?php elseif ($status === 'Ordered' && $quote['order_id']): ?>
      <p class="notice notice--ok">Ordered. <a href="<?= e(url('views/payment_success.php', ['order' => $quote['order_id']])) ?>">Track the order</a> or <a href="<?= e(url('views/invoice.php', ['order' => $quote['order_id']])) ?>">download the invoice</a>.</p>
    <?php endif; ?>

    <?php if ($quote['customer_note']): ?><p><strong>Your note:</strong> <?= e($quote['customer_note']) ?></p><?php endif; ?>
    <?php if ($quote['admin_note']): ?><p><strong>From Hisense:</strong> <?= e($quote['admin_note']) ?></p><?php endif; ?>

    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Product</th><th class="num">Qty</th><th class="num">Store price</th><th class="num">Quoted price</th><th class="num">Line total</th></tr></thead>
        <tbody>
          <?php foreach ($items as $i): $unit = $i['quoted_price'] !== null ? (float) $i['quoted_price'] : (float) $i['list_price']; ?>
            <tr>
              <td><a href="<?= e(url('views/single_product.php', ['id' => $i['product_id']])) ?>"><?= e($i['product_title']) ?></a></td>
              <td class="num"><?= (int) $i['qty'] ?></td>
              <td class="num"><?= e(money($i['list_price'])) ?></td>
              <td class="num"><?= $i['quoted_price'] !== null ? '<strong>' . e(money($i['quoted_price'])) . '</strong>' : '—' ?></td>
              <td class="num"><?= e(money($unit * (int) $i['qty'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="4">Store price total</td><td class="num"><?= e(money($quote['list_total'])) ?></td></tr>
          <?php if ($priced): ?>
            <tr><th colspan="4">Quoted total<?= $saving > 0 ? ' <span class="tag tag--ok">You save ' . e(money($saving)) . '</span>' : '' ?></th><th class="num"><?= e(money($quote['quoted_total'])) ?></th></tr>
          <?php endif; ?>
        </tfoot>
      </table>
    </div>
    <p class="muted small">Delivery is free above <?= e(money(FREE_DELIVERY_THRESHOLD)) ?>. Pay online by MoMo or card, or cash on delivery where available.</p>

    <div class="btn-row">
      <?php if ($status === 'Quoted'): ?>
        <form method="post" action="<?= e(url('actions/quote_response_action.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="quote_id" value="<?= (int) $quote['quote_id'] ?>">
          <button class="btn btn--large" type="submit" name="op" value="order">Accept and order</button>
        </form>
      <?php endif; ?>
      <?php if (in_array($status, ['Requested', 'Quoted'], true)): ?>
        <form method="post" action="<?= e(url('actions/quote_response_action.php')) ?>" data-confirm="Withdraw this quote?">
          <?= csrf_field() ?>
          <input type="hidden" name="quote_id" value="<?= (int) $quote['quote_id'] ?>">
          <button class="btn btn--large btn--ghost" type="submit" name="op" value="withdraw">Withdraw</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
