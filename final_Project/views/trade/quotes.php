<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/TradeController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_trade();
$quotes = get_my_quotes_ctr((int) current_customer_id());

$pageTitle = 'Trade · Quotes';
$tradeTab = 'quotes';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/nav.php'; ?>
  <div class="panel">
    <div class="panel__head">
      <h2>My quotes</h2>
      <a class="btn btn--small" href="<?= e(url('views/trade/order.php')) ?>">+ New quote</a>
    </div>
    <?php if (!$quotes): ?>
      <p class="muted">No quotes yet. Enter quantities on the <a href="<?= e(url('views/trade/order.php')) ?>">bulk order</a> page and choose <strong>Request a quote</strong>.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Quote</th><th>Requested</th><th class="num">Units</th><th class="num">Store price</th><th class="num">Quoted</th><th>Status</th><th class="num"></th></tr></thead>
          <tbody>
            <?php foreach ($quotes as $qt): $st = quote_status($qt); ?>
              <tr>
                <td data-label="Quote"><strong><?= e($qt['quote_no']) ?></strong></td>
                <td data-label="Requested"><?= e(date('j M Y', strtotime($qt['created_at']))) ?></td>
                <td data-label="Units" class="num"><?= (int) $qt['unit_count'] ?></td>
                <td data-label="Store price" class="num"><?= e(money($qt['list_total'])) ?></td>
                <td data-label="Quoted" class="num"><?= $qt['quoted_total'] !== null ? '<strong>' . e(money($qt['quoted_total'])) . '</strong>' : '—' ?></td>
                <td data-label="Status"><span class="<?= e(status_class($st)) ?>"><?= e($st) ?></span><?= $st === 'Quoted' ? '<br><small class="muted">until ' . e(date('j M', strtotime($qt['valid_until']))) . '</small>' : '' ?></td>
                <td class="num actions"><a class="btn btn--small btn--outline" href="<?= e(url('views/trade/quote.php', ['id' => $qt['quote_id']])) ?>">View</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
