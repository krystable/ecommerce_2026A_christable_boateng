<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
/** Admin section header + tabs. Expects $adminTab; optional $adminTitle, $adminActions (HTML of buttons). */
$tabs = [
    'dashboard' => ['Dashboard',  'views/admin/dashboard.php', 'M4 13h6V4H4v9Zm0 7h6v-5H4v5Zm10 0h6v-9h-6v9Zm0-16v5h6V4h-6Z'],
    'product'   => ['Products',   'views/admin/product.php',   'M21 8 12 3 3 8v8l9 5 9-5V8ZM3 8l9 5 9-5M12 13v8'],
    'category'  => ['Categories', 'views/admin/category.php',  'M4 6h16M4 12h16M4 18h10'],
    'brand'     => ['Brands',     'views/admin/brand.php',     'M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8ZM7.5 7.5h.01'],
    'seasons'   => ['Sales seasons', 'views/admin/seasons.php', 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm4 10 6 0M12 11v6'],
    'orders'    => ['Orders',     'views/admin/orders.php',    'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4H6ZM3 6h18M16 10a4 4 0 0 1-8 0'],
    'trade'     => ['Trade & quotes', 'views/admin/trade.php', 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 10h.01M15 10h.01'],
    'service'   => ['Service',    'views/admin/service.php',   'M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4 2.5-2.5Z'],
    'reviews'   => ['Reviews',    'views/admin/reviews.php',   'm12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9L12 3Z'],
    'resources' => ['Downloads',  'views/admin/resources.php', 'M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2'],
];
?>
<div class="admin-head">
  <div>
    <p class="admin-head__kicker">Store admin</p>
    <h1><?= e($adminTitle ?? ($tabs[$adminTab ?? 'dashboard'][0] ?? 'Admin')) ?></h1>
  </div>
  <?php if (!empty($adminActions)): ?><div class="admin-head__actions"><?= $adminActions ?></div><?php endif; ?>
</div>
<nav class="admin-tabs" aria-label="Admin sections">
  <?php foreach ($tabs as $key => [$label, $path, $d]): ?>
    <a href="<?= e(url($path)) ?>" class="<?= ($adminTab ?? '') === $key ? 'is-active' : '' ?>" <?= ($adminTab ?? '') === $key ? 'aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="<?= $d ?>"/></svg>
      <?= e($label) ?>
    </a>
  <?php endforeach; ?>
  <a class="admin-tabs__store" href="<?= e(url('index.php')) ?>">View store ↗</a>
</nav>
