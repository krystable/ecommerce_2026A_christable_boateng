<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/TradeController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

$account = is_logged_in() ? get_trade_account_ctr((int) current_customer_id()) : null;
$approved = $account && $account['status'] === 'Approved';
if ($approved) {
    $quotes = get_my_quotes_ctr((int) current_customer_id());
    $orders = get_customer_orders_ctr((int) current_customer_id());
}
$old = $_SESSION['old'] ?? [];
$o = fn(string $k, string $d = '') => e($old[$k] ?? ($account[$k] ?? $d));

$pageTitle = 'Trade portal';
$tradeTab = 'index';
$tradeTitle = $approved ? 'Welcome back' : 'Hisense trade accounts';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php if ($approved): ?>
    <?php include __DIR__ . '/nav.php'; ?>
    <?php
      $open = array_filter($quotes, fn($q) => in_array(quote_status($q), ['Requested', 'Quoted'], true));
      $ready = array_filter($quotes, fn($q) => quote_status($q) === 'Quoted');
      $spend = array_sum(array_map(fn($x) => $x['order_status'] === 'Cancelled' ? 0 : (float) $x['order_amount'], $orders));
    ?>
    <div class="kpis kpis--seasons">
      <div class="kpi"><span>Account</span><strong><?= e($account['business_type']) ?></strong></div>
      <div class="kpi"><span>Open quotes</span><strong><?= count($open) ?></strong></div>
      <div class="kpi"><span>Ready to order</span><strong><?= count($ready) ?></strong></div>
      <div class="kpi"><span>Total purchases</span><strong><?= e(money($spend)) ?></strong></div>
    </div>

    <div class="trade-actions">
      <a class="trade-card" href="<?= e(url('views/trade/order.php')) ?>"><strong>Bulk order</strong><span>Enter quantities for many products on one page, then add them all to your cart or ask for a quote.</span></a>
      <a class="trade-card" href="<?= e(url('views/trade/quotes.php')) ?>"><strong>Quotes</strong><span>Ask for project or volume pricing. Accept a quote to order at the agreed prices.</span></a>
      <a class="trade-card" href="<?= e(url('views/trade/resources.php')) ?>"><strong>Product resources</strong><span>Spec sheets, manuals and brochures for your sales team and customers.</span></a>
    </div>

    <div class="panel">
      <div class="panel__head"><h2>Orders and invoices</h2></div>
      <?php if (!$orders): ?>
        <p class="muted">No orders yet. Start with a <a href="<?= e(url('views/trade/order.php')) ?>">bulk order</a>.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table table--cards">
            <thead><tr><th>Invoice</th><th>Date</th><th class="num">Units</th><th class="num">Amount</th><th>Status</th><th class="num">Documents</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $ord): ?>
                <tr>
                  <td data-label="Invoice"><strong><?= e($ord['invoice_no']) ?></strong><?= $ord['quote_id'] ? ' <span class="tag tag--muted">Quote</span>' : '' ?></td>
                  <td data-label="Date"><?= e(date('j M Y', strtotime($ord['order_date']))) ?></td>
                  <td data-label="Units" class="num"><?= (int) $ord['item_count'] ?></td>
                  <td data-label="Amount" class="num"><?= e(money($ord['order_amount'])) ?></td>
                  <td data-label="Status"><span class="<?= e(status_class($ord['order_status'])) ?>"><?= e($ord['order_status']) ?></span></td>
                  <td class="num actions">
                    <a class="btn btn--small btn--outline" href="<?= e(url('views/invoice.php', ['order' => $ord['order_id']])) ?>">Invoice</a>
                    <a class="btn btn--small btn--ghost" href="<?= e(url('views/payment_success.php', ['order' => $ord['order_id']])) ?>">Track</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

  <?php else: ?>
    <section class="trade-hero">
      <div>
        <p class="admin-head__kicker">For dealers, retailers and businesses</p>
        <h1>Buy Hisense in bulk</h1>
        <p class="lead">Approved trade customers order many products on one page, ask for volume quotes, download invoices and get spec sheets and manuals for every product.</p>
        <ul class="ticks">
          <li>Bulk order form with stock levels</li>
          <li>Quotes priced by our trade team, valid up to <?= QUOTE_MAX_DAYS ?> days</li>
          <li>Business invoices with your TIN</li>
          <li>Spec sheets, manuals and brochures</li>
        </ul>
      </div>

      <div class="panel">
        <?php if (!is_logged_in()): ?>
          <h2>Apply for a trade account</h2>
          <p>Log in or create a customer account first, then come back to this page to apply.</p>
          <div class="btn-row">
            <a class="btn" href="<?= e(url('views/login.php')) ?>">Log in</a>
            <a class="btn btn--ghost" href="<?= e(url('views/register.php')) ?>">Create an account</a>
          </div>
        <?php elseif ($account && $account['status'] === 'Pending'): ?>
          <h2>Application received</h2>
          <p><strong><?= e($account['business_name']) ?></strong> (<?= e($account['business_type']) ?>) is waiting for review. We check business registration and TIN within 2 working days.</p>
          <p class="muted small">Applied <?= e(date('j M Y', strtotime($account['created_at']))) ?>.</p>
        <?php else: ?>
          <?php if ($account && $account['status'] === 'Rejected'): ?>
            <p class="notice">Your last application was not approved<?= $account['admin_note'] ? ': ' . e($account['admin_note']) : '.' ?> You can correct the details and apply again.</p>
          <?php endif; ?>
          <form class="form" method="post" action="<?= e(url('actions/apply_trade_action.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <h2>Apply for a trade account</h2>
            <div class="field">
              <label for="business_name">Registered business name</label>
              <input id="business_name" name="business_name" required data-rule="required" maxlength="120" value="<?= $o('business_name') ?>">
              <small class="field__error"></small>
            </div>
            <div class="field">
              <label for="business_type">Type of business</label>
              <select id="business_type" name="business_type" required data-rule="required">
                <option value="">Choose…</option>
                <?php foreach (['Dealer' => 'Dealer (resells Hisense)', 'Retailer' => 'Retailer / shop', 'Corporate' => 'Corporate buyer (offices, hotels, schools)'] as $k => $label): ?>
                  <option value="<?= $k ?>" <?= ($old['business_type'] ?? ($account['business_type'] ?? '')) === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
              <small class="field__error"></small>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="registration_no">Registration number</label>
                <input id="registration_no" name="registration_no" required data-rule="required" maxlength="20" value="<?= $o('registration_no') ?>" placeholder="CS123456789">
                <small class="field__error"></small>
              </div>
              <div class="field">
                <label for="tin">GRA TIN</label>
                <input id="tin" name="tin" required data-rule="required" maxlength="11" value="<?= $o('tin') ?>" placeholder="C0012345678">
                <small class="field__error"></small>
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="business_phone">Business phone</label>
                <input id="business_phone" name="business_phone" type="tel" required data-rule="phone" value="<?= $o('business_phone') ?>">
                <small class="field__error"></small>
              </div>
              <div class="field">
                <label for="region">Region</label>
                <select id="region" name="region" required data-rule="required">
                  <option value="">Choose…</option>
                  <?php foreach (ghana_regions() as $r): ?><option <?= ($old['region'] ?? ($account['region'] ?? '')) === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                </select>
                <small class="field__error"></small>
              </div>
            </div>
            <div class="field">
              <label for="business_address">Business address</label>
              <input id="business_address" name="business_address" required data-rule="address" maxlength="255" value="<?= $o('business_address') ?>">
              <small class="field__error"></small>
            </div>
            <button class="btn btn--block" type="submit">Submit application</button>
          </form>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
