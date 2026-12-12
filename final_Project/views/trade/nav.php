<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
/** Trade portal tabs. Expects $tradeTab. */
$ttabs = ['index' => ['Overview', 'views/trade/index.php'], 'order' => ['Bulk order', 'views/trade/order.php'],
          'quotes' => ['Quotes', 'views/trade/quotes.php'], 'resources' => ['Product resources', 'views/trade/resources.php']];
?>
<div class="admin-head">
  <div>
    <p class="admin-head__kicker">Trade portal<?= !empty($tradeAccount['business_name']) ? ' · ' . e($tradeAccount['business_name']) : '' ?></p>
    <h1><?= e($tradeTitle ?? $ttabs[$tradeTab][0]) ?></h1>
  </div>
</div>
<nav class="admin-tabs" aria-label="Trade portal">
  <?php foreach ($ttabs as $key => [$label, $path]): ?>
    <a href="<?= e(url($path)) ?>" class="<?= $tradeTab === $key ? 'is-active' : '' ?>" <?= $tradeTab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
