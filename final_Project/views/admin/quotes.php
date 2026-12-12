<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/TradeController.php';

require_admin();

$quote = isset($_GET['id']) ? get_quote_ctr((int) $_GET['id']) : null;
$items = $quote ? get_quote_items_ctr((int) $quote['quote_id']) : [];
$filter = (string) ($_GET['status'] ?? '');
$quotes = $quote ? [] : get_all_quotes_ctr($filter);
$old = $_SESSION['old'] ?? [];

$pageTitle  = 'Admin · Quotes';
$adminTab   = 'trade';
$adminTitle = $quote ? 'Quote ' . $quote['quote_no'] : 'Trade quotes';
$adminActions = '<a class="btn btn--outline" href="' . e(url('views/admin/trade.php')) . '">Trade accounts</a>';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <?php if ($quote): $st = quote_status($quote); $editable = in_array($quote['status'], ['Requested', 'Quoted'], true); ?>
    <a class="back-link" href="<?= e(url('views/admin/quotes.php')) ?>">← All quotes</a>
    <form class="panel form form--wide" method="post" action="<?= e(url('actions/price_quote_action.php')) ?>" data-quote-form>
      <?= csrf_field() ?>
      <input type="hidden" name="quote_id" value="<?= (int) $quote['quote_id'] ?>">
      <div class="panel__head">
        <h2><?= e($quote['business_name'] ?: $quote['customer_name']) ?> <span class="<?= e(status_class($st)) ?>"><?= e($st) ?></span></h2>
        <span class="muted"><?= e($quote['customer_name']) ?> · <?= e($quote['customer_email']) ?> · requested <?= e(date('j M Y', strtotime($quote['created_at']))) ?></span>
      </div>
      <?php if ($quote['customer_note']): ?><p class="note"><strong>Customer note:</strong> <?= e($quote['customer_note']) ?></p><?php endif; ?>

      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Product</th><th class="num">Qty</th><th class="num">In stock</th><th class="num">Store price</th><th class="num">Quoted unit price</th><th class="num">Line total</th></tr></thead>
          <tbody>
            <?php foreach ($items as $i): $pid = (int) $i['product_id']; $val = $old['price'][$pid] ?? ($i['quoted_price'] ?? ''); ?>
              <tr data-quote-row data-qty="<?= (int) $i['qty'] ?>" data-list="<?= e((string) $i['list_price']) ?>">
                <td><?= e($i['product_title']) ?></td>
                <td class="num"><?= (int) $i['qty'] ?></td>
                <td class="num"><span class="<?= (int) $i['product_stock'] < (int) $i['qty'] ? 'stock--low' : '' ?>"><?= (int) $i['product_stock'] ?></span></td>
                <td class="num"><?= e(money($i['list_price'])) ?></td>
                <td class="num">
                  <?php if ($editable): ?>
                    <label class="sr-only" for="price-<?= $pid ?>">Unit price for <?= e($i['product_title']) ?></label>
                    <input class="price-input" id="price-<?= $pid ?>" name="price[<?= $pid ?>]" inputmode="decimal" required value="<?= e((string) $val) ?>" placeholder="<?= e((string) $i['list_price']) ?>">
                  <?php else: ?>
                    <?= $i['quoted_price'] !== null ? e(money($i['quoted_price'])) : '—' ?>
                  <?php endif; ?>
                </td>
                <td class="num" data-line><?= $i['quoted_price'] !== null ? e(money((float) $i['quoted_price'] * (int) $i['qty'])) : '—' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td colspan="5">Store price total</td><td class="num"><?= e(money($quote['list_total'])) ?></td></tr>
            <tr><th colspan="5">Quoted total <span class="muted small" data-quote-discount></span></th><th class="num" data-quote-total><?= $quote['quoted_total'] !== null ? e(money($quote['quoted_total'])) : '—' ?></th></tr>
          </tfoot>
        </table>
      </div>

      <?php if ($editable): ?>
        <div class="field-row">
          <div class="field">
            <label for="quick_pct">Quick fill: % off store price</label>
            <input id="quick_pct" type="number" min="0" max="50" step="1" placeholder="e.g. 8" data-quote-pct>
            <small class="field__hint">Fills every unit price, rounded to whole cedis. You can still edit each line.</small>
          </div>
          <div class="field">
            <label for="valid_until">Valid until</label>
            <input id="valid_until" name="valid_until" type="date" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . QUOTE_MAX_DAYS . ' days')) ?>" value="<?= e($old['valid_until'] ?? ($quote['valid_until'] ?: date('Y-m-d', strtotime('+14 days')))) ?>">
          </div>
        </div>
        <div class="field">
          <label for="admin_note">Message to the customer <span class="muted">(optional)</span></label>
          <textarea id="admin_note" name="admin_note" rows="2" maxlength="1000" placeholder="e.g. Includes free delivery to one site in Accra."><?= e($old['admin_note'] ?? ($quote['admin_note'] ?? '')) ?></textarea>
        </div>
        <div class="btn-row">
          <button class="btn btn--large" type="submit" name="op" value="price"><?= $quote['status'] === 'Quoted' ? 'Update quote' : 'Send quote' ?></button>
          <button class="btn btn--large btn--danger-ghost" type="submit" name="op" value="decline" formnovalidate data-confirm-click="Decline this quote request?">Decline</button>
        </div>
      <?php else: ?>
        <?php if ($quote['admin_note']): ?><p><strong>Message sent:</strong> <?= e($quote['admin_note']) ?></p><?php endif; ?>
        <?php if ($quote['order_id']): ?><p><a href="<?= e(url('views/invoice.php', ['order' => $quote['order_id']])) ?>">View the order invoice →</a></p><?php endif; ?>
      <?php endif; ?>
    </form>

  <?php else: ?>
    <nav class="chip-row" aria-label="Filter quotes">
      <?php foreach (['' => 'All', 'Requested' => 'To price', 'Quoted' => 'Sent', 'Ordered' => 'Ordered', 'Declined' => 'Declined', 'Withdrawn' => 'Withdrawn'] as $k => $label): ?>
        <a class="chip<?= $filter === $k ? ' is-active' : '' ?>" href="<?= e(url('views/admin/quotes.php', ['status' => $k])) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="panel">
      <?php if (!$quotes): ?>
        <p class="muted">No quotes here.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table table--cards">
            <thead><tr><th>Quote</th><th>Customer</th><th class="num">Products</th><th class="num">Store price</th><th class="num">Quoted</th><th>Status</th><th class="num"></th></tr></thead>
            <tbody>
              <?php foreach ($quotes as $qt): $st = quote_status($qt); ?>
                <tr>
                  <td data-label="Quote"><span class="cell-stack"><strong><?= e($qt['quote_no']) ?></strong><span class="muted small"><?= e(date('j M Y', strtotime($qt['created_at']))) ?></span></span></td>
                  <td data-label="Customer"><span class="cell-stack"><?= e($qt['business_name'] ?: $qt['customer_name']) ?><span class="muted small"><?= e($qt['customer_email']) ?></span></span></td>
                  <td data-label="Products" class="num"><?= (int) $qt['line_count'] ?> · <?= (int) $qt['unit_count'] ?> units</td>
                  <td data-label="Store price" class="num"><?= e(money($qt['list_total'])) ?></td>
                  <td data-label="Quoted" class="num"><?= $qt['quoted_total'] !== null ? e(money($qt['quoted_total'])) : '—' ?></td>
                  <td data-label="Status"><span class="<?= e(status_class($st)) ?>"><?= e($st) ?></span></td>
                  <td class="num actions"><a class="btn btn--small <?= $qt['status'] === 'Requested' ? '' : 'btn--outline' ?>" href="<?= e(url('views/admin/quotes.php', ['id' => $qt['quote_id']])) ?>"><?= $qt['status'] === 'Requested' ? 'Price it' : 'Open' ?></a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
