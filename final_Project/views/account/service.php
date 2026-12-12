<?php
// AI declaration: see controllers/ServiceController.php (after-sales).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ServiceController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_login();

$cid        = (int) current_customer_id();
$customer   = get_customer_ctr($cid);
$items      = service_items_ctr($cid);
$installable = array_values(array_filter($items, fn($i) => $i['installable'] && !$i['booked']));
$warranties = get_my_warranties_ctr($cid);
$bookings   = get_my_installations_ctr($cid);
$products   = get_all_products_ctr();
usort($products, fn($a, $b) => strcmp($a['product_title'], $b['product_title']));
$registered = array_column($warranties, 'order_id', 'product_id');
$focusOrder = (int) ($_GET['order'] ?? 0);

$old  = $_SESSION['old'] ?? [];
$o    = fn(string $k, string $d = '') => e($old[$k] ?? $d);
$source = $old['source'] ?? ($items ? 'order' : 'other');

$pageTitle = 'Warranty & installation';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page">
  <a class="back-link" href="<?= e(url('views/account/my_account.php')) ?>">← My account</a>
  <h1>Warranty &amp; installation</h1>
  <p class="muted lead">Every Hisense product sold in Ghana carries a <?= WARRANTY_YEARS ?>-year warranty. Register it here, and book a Hisense technician to install TVs, air conditioners, washing machines and cookers.</p>

  <div class="service-grid">
    <form class="panel form" id="warranty" method="post" action="<?= e(url('actions/register_warranty_action.php')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <h2>Register a warranty</h2>
      <fieldset class="segmented">
        <legend class="sr-only">Where did you buy it?</legend>
        <label><input type="radio" name="source" value="order" <?= $source === 'order' ? 'checked' : '' ?> data-toggle-source> Bought on this site</label>
        <label><input type="radio" name="source" value="other" <?= $source === 'other' ? 'checked' : '' ?> data-toggle-source> Bought in a shop</label>
      </fieldset>

      <div data-source="order">
        <div class="field">
          <label for="order_item">Product</label>
          <select id="order_item" name="order_item">
            <?php if (!$items): ?><option value="">You have no orders yet</option><?php endif; ?>
            <?php foreach ($items as $i): $key = $i['order_id'] . ':' . $i['product_id']; ?>
              <option value="<?= e($key) ?>" <?= ($old['order_item'] ?? '') === $key || (!$old && $focusOrder === $i['order_id']) ? 'selected' : '' ?>>
                <?= e($i['product_title']) ?> · <?= e($i['invoice_no']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="field__hint">Purchase date and proof of purchase come from your order, so it is verified at once.</small>
        </div>
      </div>

      <div data-source="other">
        <div class="field">
          <label for="product_id">Product</label>
          <select id="product_id" name="product_id">
            <option value="">Choose the product…</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= (int) $p['product_id'] ?>" <?= ($old['product_id'] ?? '') === (string) $p['product_id'] ? 'selected' : '' ?>><?= e($p['product_title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="purchase_date">Purchase date</label>
            <input id="purchase_date" name="purchase_date" type="date" max="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d', strtotime('-' . WARRANTY_YEARS . ' years')) ?>" value="<?= $o('purchase_date') ?>">
          </div>
          <div class="field">
            <label for="purchased_from">Shop or dealer</label>
            <input id="purchased_from" name="purchased_from" maxlength="100" value="<?= $o('purchased_from') ?>" placeholder="e.g. Hisense Showroom, Spintex">
          </div>
        </div>
      </div>

      <div class="field">
        <label for="serial_no">Serial number</label>
        <input id="serial_no" name="serial_no" required data-rule="required" maxlength="30" value="<?= $o('serial_no') ?>" placeholder="e.g. 55A6K-GH-2026-000123" autocomplete="off">
        <small class="field__hint">On the sticker at the back or side of the product, and on the box.</small>
        <small class="field__error"></small>
      </div>
      <button class="btn" type="submit">Register warranty</button>
    </form>

    <form class="panel form" id="installation" method="post" action="<?= e(url('actions/book_installation_action.php')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <h2>Book installation</h2>
      <?php if (!$installable): ?>
        <p class="muted">Nothing to install right now. When you buy a TV, air conditioner, washing machine, cooker or dishwasher, you can book a technician here.</p>
      <?php else: ?>
        <div class="field">
          <label for="install_item">Item</label>
          <select id="install_item" name="order_item" required data-rule="required" data-install-item>
            <?php foreach ($installable as $i): $key = $i['order_id'] . ':' . $i['product_id']; ?>
              <option value="<?= e($key) ?>" data-address="<?= e($i['address']) ?>" data-phone="<?= e($i['phone']) ?>" <?= ($old['order_item'] ?? '') === $key || (!$old && $focusOrder === $i['order_id']) ? 'selected' : '' ?>>
                <?= e($i['product_title']) ?> · <?= e(installation_fee_label($i['product_title'])) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="preferred_date">Preferred date</label>
            <input id="preferred_date" name="preferred_date" type="date" required data-rule="required" min="<?= date('Y-m-d', strtotime('+2 days')) ?>" max="<?= date('Y-m-d', strtotime('+60 days')) ?>" value="<?= $o('preferred_date') ?>">
            <small class="field__hint">Monday to Saturday, from 2 days’ time.</small>
            <small class="field__error"></small>
          </div>
          <div class="field">
            <label for="time_slot">Time</label>
            <select id="time_slot" name="time_slot" required data-rule="required">
              <?php foreach (install_time_slots() as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= ($old['time_slot'] ?? '') === $k ? 'selected' : '' ?>><?= e($k) ?> (<?= e($label) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <?php $first = $installable[0]; ?>
        <div class="field">
          <label for="address">Installation address</label>
          <input id="address" name="address" required data-rule="address" maxlength="255" value="<?= $o('address', $first['address']) ?>" data-install-address>
          <small class="field__error"></small>
        </div>
        <div class="field">
          <label for="contact_phone">Phone for the technician</label>
          <input id="contact_phone" name="contact_phone" type="tel" required data-rule="phone" value="<?= $o('contact_phone', $first['phone']) ?>" data-install-phone>
          <small class="field__error"></small>
        </div>
        <div class="field">
          <label for="notes">Notes <span class="muted">(optional)</span></label>
          <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="e.g. 3rd floor, wall is concrete, gate code 1234"><?= $o('notes') ?></textarea>
        </div>
        <button class="btn" type="submit">Request installation</button>
      <?php endif; ?>
    </form>
  </div>

  <section class="section" id="my-warranties">
    <h2>My warranties</h2>
    <?php if (!$warranties): ?>
      <p class="muted">No products registered yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Product</th><th>Serial number</th><th>Bought</th><th>Covered until</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($warranties as $w): $active = $w['expires_on'] >= date('Y-m-d'); ?>
              <tr>
                <td data-label="Product"><strong><?= e($w['product_title']) ?></strong></td>
                <td data-label="Serial"><code><?= e($w['serial_no']) ?></code></td>
                <td data-label="Bought"><span class="cell-stack"><?= e(date('j M Y', strtotime($w['purchase_date']))) ?><span class="muted small"><?= e($w['invoice_no'] ?: $w['purchased_from']) ?></span></span></td>
                <td data-label="Covered until"><?= e(date('j M Y', strtotime($w['expires_on']))) ?><?= $active ? '' : ' <span class="tag tag--muted">Expired</span>' ?></td>
                <td data-label="Status"><span class="<?= e(status_class($w['status'])) ?>"><?= e($w['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="section" id="my-installations">
    <h2>My installation bookings</h2>
    <?php if (!$bookings): ?>
      <p class="muted">No installations booked.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Item</th><th>Visit</th><th>Address</th><th>Status</th><th class="num"></th></tr></thead>
          <tbody>
            <?php foreach ($bookings as $b): ?>
              <tr>
                <td data-label="Item"><span class="cell-stack"><strong><?= e($b['product_title']) ?></strong><span class="muted small"><?= e($b['invoice_no']) ?></span></span></td>
                <td data-label="Visit"><span class="cell-stack"><?= e(date('D j M Y', strtotime($b['scheduled_for'] ?: $b['preferred_date']))) ?><span class="muted small"><?= e($b['time_slot']) ?><?= $b['scheduled_for'] ? ' · confirmed' : ' · requested' ?></span></span></td>
                <td data-label="Address"><?= e($b['address']) ?></td>
                <td data-label="Status"><span class="<?= e(status_class($b['status'])) ?>"><?= e($b['status']) ?></span></td>
                <td class="num actions">
                  <?php if (in_array($b['status'], ['Requested', 'Scheduled'], true)): ?>
                    <form method="post" action="<?= e(url('actions/cancel_installation_action.php')) ?>" data-confirm="Cancel this installation visit?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="install_id" value="<?= (int) $b['install_id'] ?>">
                      <button class="btn btn--small btn--danger-ghost" type="submit">Cancel</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
