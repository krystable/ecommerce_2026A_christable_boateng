<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/TradeController.php';

require_admin();

$status   = (string) ($_GET['status'] ?? '');
$accounts = get_trade_accounts_ctr($status);
$counts   = trade_account_counts_ctr();
$qCounts  = quote_counts_ctr();

$pageTitle  = 'Admin · Trade accounts';
$adminTab   = 'trade';
$adminTitle = 'Trade accounts';
$adminActions = '<a class="btn btn--outline" href="' . e(url('views/admin/quotes.php')) . '">Quotes' . (!empty($qCounts['Requested']) ? ' (' . (int) $qCounts['Requested'] . ' new)' : '') . '</a>';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <div class="kpis kpis--seasons">
    <a class="kpi" href="<?= e(url('views/admin/trade.php', ['status' => 'Pending'])) ?>"><span>Waiting for review</span><strong><?= (int) ($counts['Pending'] ?? 0) ?></strong></a>
    <a class="kpi" href="<?= e(url('views/admin/trade.php', ['status' => 'Approved'])) ?>"><span>Approved</span><strong><?= (int) ($counts['Approved'] ?? 0) ?></strong></a>
    <a class="kpi" href="<?= e(url('views/admin/trade.php', ['status' => 'Rejected'])) ?>"><span>Rejected</span><strong><?= (int) ($counts['Rejected'] ?? 0) ?></strong></a>
    <a class="kpi" href="<?= e(url('views/admin/quotes.php', ['status' => 'Requested'])) ?>"><span>Quotes to price</span><strong><?= (int) ($qCounts['Requested'] ?? 0) ?></strong></a>
  </div>

  <div class="panel">
    <div class="panel__head">
      <h2><?= $status ? e($status) . ' accounts' : 'All trade accounts' ?></h2>
      <?php if ($status): ?><a href="<?= e(url('views/admin/trade.php')) ?>">Show all</a><?php endif; ?>
    </div>
    <?php if (!$accounts): ?>
      <p class="muted">No trade accounts here.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Business</th><th>Contact</th><th>Registration</th><th class="num">Purchases</th><th>Status</th><th class="num">Review</th></tr></thead>
          <tbody>
            <?php foreach ($accounts as $a): ?>
              <tr>
                <td data-label="Business" class="table__title"><strong><?= e($a['business_name']) ?></strong><span class="muted small"><?= e($a['business_type']) ?> · <?= e($a['business_address']) ?>, <?= e($a['region']) ?></span></td>
                <td data-label="Contact"><span class="cell-stack"><?= e($a['customer_name']) ?><span class="muted small"><?= e($a['customer_email']) ?> · <?= e($a['business_phone']) ?></span></span></td>
                <td data-label="Registration"><span class="cell-stack"><code><?= e($a['registration_no']) ?></code><span class="muted small">TIN <?= e($a['tin']) ?></span></span></td>
                <td data-label="Purchases" class="num"><span class="cell-stack"><?= e(money($a['spend'])) ?><span class="muted small"><?= (int) $a['order_count'] ?> order<?= (int) $a['order_count'] === 1 ? '' : 's' ?></span></span></td>
                <td data-label="Status"><span class="cell-stack"><span class="<?= e(status_class($a['status'])) ?>"><?= e($a['status']) ?></span><span class="muted small"><?= e($a['reviewed_at'] ? 'Reviewed ' . date('j M Y', strtotime($a['reviewed_at'])) : 'Applied ' . date('j M Y', strtotime($a['created_at']))) ?></span></span></td>
                <td class="num actions">
                  <form class="review-trade" method="post" action="<?= e(url('actions/review_trade_action.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="trade_id" value="<?= (int) $a['trade_id'] ?>">
                    <label class="sr-only" for="note-<?= (int) $a['trade_id'] ?>">Note</label>
                    <input id="note-<?= (int) $a['trade_id'] ?>" name="admin_note" maxlength="255" placeholder="Note (optional)" value="<?= e($a['admin_note'] ?? '') ?>">
                    <?php if ($a['status'] !== 'Approved'): ?><button class="btn btn--small" type="submit" name="status" value="Approved">Approve</button><?php endif; ?>
                    <?php if ($a['status'] !== 'Rejected'): ?><button class="btn btn--small btn--danger-ghost" type="submit" name="status" value="Rejected">Reject</button><?php endif; ?>
                  </form>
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
