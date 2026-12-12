<?php
// AI declaration: see controllers/ServiceController.php (after-sales).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ServiceController.php';

require_admin();

$installs   = get_all_installations_ctr();
$warranties = get_all_warranties_ctr();
$c = service_counts_ctr();

$pageTitle  = 'Admin · Service';
$adminTab   = 'service';
$adminTitle = 'Installation & warranty';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <div class="kpis kpis--seasons">
    <a class="kpi" href="#installations"><span>Installs to schedule</span><strong><?= (int) ($c['install_requested'] ?? 0) ?></strong></a>
    <a class="kpi" href="#installations"><span>Scheduled visits</span><strong><?= (int) ($c['install_scheduled'] ?? 0) ?></strong></a>
    <a class="kpi" href="#warranties"><span>Warranties to verify</span><strong><?= (int) ($c['warranty_pending'] ?? 0) ?></strong></a>
    <a class="kpi" href="#warranties"><span>Registered warranties</span><strong><?= (int) ($c['warranty_total'] ?? 0) ?></strong></a>
  </div>

  <div class="panel" id="installations">
    <h2>Installation bookings</h2>
    <?php if (!$installs): ?>
      <p class="muted">No bookings yet. Customers book from their order page after buying a TV, AC, washing machine or cooker.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Item</th><th>Customer</th><th>Requested</th><th>Address</th><th>Status</th><th class="num">Update</th></tr></thead>
          <tbody>
            <?php foreach ($installs as $b): ?>
              <tr>
                <td data-label="Item" class="table__title"><strong><?= e($b['product_title']) ?></strong><span class="muted small"><?= e($b['invoice_no']) ?> · <?= e(installation_fee_label($b['product_title'])) ?></span></td>
                <td data-label="Customer"><span class="cell-stack"><?= e($b['customer_name']) ?><span class="muted small"><?= e($b['contact_phone']) ?></span></span></td>
                <td data-label="Requested"><span class="cell-stack"><?= e(date('D j M', strtotime($b['preferred_date']))) ?><span class="muted small"><?= e($b['time_slot']) ?></span></span></td>
                <td data-label="Address"><span class="cell-stack"><?= e($b['address']) ?><?php if ($b['notes']): ?><span class="muted small"><?= e($b['notes']) ?></span><?php endif; ?></span></td>
                <td data-label="Status"><span class="cell-stack"><span class="<?= e(status_class($b['status'])) ?>"><?= e($b['status']) ?></span><?php if ($b['scheduled_for']): ?><span class="muted small">Visit <?= e(date('j M', strtotime($b['scheduled_for']))) ?></span><?php endif; ?></span></td>
                <td class="num actions">
                  <form class="inline-form inline-form--wrap" method="post" action="<?= e(url('actions/update_installation_action.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="install_id" value="<?= (int) $b['install_id'] ?>">
                    <label class="sr-only" for="vd-<?= (int) $b['install_id'] ?>">Visit date</label>
                    <input id="vd-<?= (int) $b['install_id'] ?>" type="date" name="scheduled_for" value="<?= e($b['scheduled_for'] ?: $b['preferred_date']) ?>">
                    <label class="sr-only" for="is-<?= (int) $b['install_id'] ?>">Status</label>
                    <select id="is-<?= (int) $b['install_id'] ?>" name="status">
                      <?php foreach (install_statuses() as $s): ?><option <?= $b['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn--small" type="submit">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="panel" id="warranties">
    <h2>Warranty registrations</h2>
    <?php if (!$warranties): ?>
      <p class="muted">No registrations yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Product</th><th>Serial</th><th>Customer</th><th>Bought</th><th>Status</th><th class="num">Update</th></tr></thead>
          <tbody>
            <?php foreach ($warranties as $w): ?>
              <tr>
                <td data-label="Product"><strong><?= e($w['product_title']) ?></strong></td>
                <td data-label="Serial"><code><?= e($w['serial_no']) ?></code></td>
                <td data-label="Customer"><span class="cell-stack"><?= e($w['customer_name']) ?><span class="muted small"><?= e($w['customer_email']) ?></span></span></td>
                <td data-label="Bought"><span class="cell-stack"><?= e(date('j M Y', strtotime($w['purchase_date']))) ?><span class="muted small"><?= e($w['invoice_no'] ?: $w['purchased_from']) ?></span></span></td>
                <td data-label="Status"><span class="<?= e(status_class($w['status'])) ?>"><?= e($w['status']) ?></span></td>
                <td class="num actions">
                  <?php if ($w['status'] !== 'Verified'): ?>
                    <form method="post" action="<?= e(url('actions/update_warranty_action.php')) ?>"><?= csrf_field() ?><input type="hidden" name="warranty_id" value="<?= (int) $w['warranty_id'] ?>"><button class="btn btn--small" type="submit" name="status" value="Verified">Verify</button></form>
                  <?php endif; ?>
                  <?php if ($w['status'] !== 'Rejected'): ?>
                    <form method="post" action="<?= e(url('actions/update_warranty_action.php')) ?>"><?= csrf_field() ?><input type="hidden" name="warranty_id" value="<?= (int) $w['warranty_id'] ?>"><button class="btn btn--small btn--danger-ghost" type="submit" name="status" value="Rejected">Reject</button></form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
