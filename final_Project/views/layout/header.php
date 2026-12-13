<?php
/*
 * AI declaration: Storefront pages and shared layout
 *
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Visual design of the header, mega-menu, footer and home page.
 * - Hero carousel, deal rails and countdown timers (site.js).
 * - Product card extras: Quick Buy, Details, Compare, rating stars and
 *   the wishlist heart.
 * - Mobile menu and responsive layout.
 *
 * Independently developed:
 * - Page structure and the shared header and footer layout.
 * - Category, brand, search, filter, sort and pagination pages.
 * - The single product page.
 * - Connecting the views to the controllers.
 *
 * This declaration also covers:
 *   index.php, views/home.php, views/all_products.php,
 *   views/search_results.php, views/single_product.php,
 *   views/layout/footer.php, views/layout/pagination.php,
 *   views/layout/product_card.php, views/layout/sidebar.php, js/site.js
 */
/** Optional before include: $pageTitle, $bodyClass. */
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/CartController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/SeasonController.php';
require_once __DIR__ . '/../../controllers/WishlistController.php';
require_once __DIR__ . '/../../controllers/TradeController.php';
require_once __DIR__ . '/ui.php';

ensure_session_customer_ctr();

$navCategories = get_all_categories_ctr();
$cartCount     = cart_count_ctr();
$wishCount     = wishlist_count_ctr();
$tradeAccount  = is_logged_in() ? get_trade_account_ctr((int) current_customer_id()) : null;
$liveSeason    = get_live_season_ctr();
$searchQuery   = isset($_GET['q']) ? (string) $_GET['q'] : '';
$pageTitle     = isset($pageTitle) ? $pageTitle . ' | ' . APP_NAME : APP_NAME . ' | TVs, Fridges, ACs & Home Appliances';

$topCategories = $navCategories;
usort($topCategories, fn($a, $b) => (int) $b['product_count'] <=> (int) $a['product_count']);
$topCategories = array_slice($topCategories, 0, 4);

$icon = [
    'search'  => '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" d="M10.5 18a7.5 7.5 0 1 0 0-15 7.5 7.5 0 0 0 0 15Zm5.3-2.2L21 21"/></svg>',
    'user'    => '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm-8 9c.8-4 4-6 8-6s7.2 2 8 6"/></svg>',
    'cart'    => '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.2 11.2a1.5 1.5 0 0 0 1.5 1.3h8.9a1.5 1.5 0 0 0 1.5-1.2L21 8H6.2M9 21h.01M18 21h.01"/></svg>',
    'menu'    => '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>',
    'chevron' => '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="m6 9 6 6 6-6"/></svg>',
    'heart'   => '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" d="M12 20.5s-7.5-4.6-9.2-9.3C1.6 7.8 3.8 4.5 7.2 4.5c2 0 3.6 1.1 4.8 2.8 1.2-1.7 2.8-2.8 4.8-2.8 3.4 0 5.6 3.3 4.4 6.7-1.7 4.7-9.2 9.3-9.2 9.3Z"/></svg>',
    'grid'    => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg>',
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Shop Hisense TVs, refrigerators, freezers, air conditioners and home appliances online in Ghana. Pay with Mobile Money or card, with delivery nationwide.">
  <meta name="theme-color" content="#0a0a0b">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="icon" href="<?= e(url('images/favicon.svg')) ?>" type="image/svg+xml">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>

<div class="utility">
  <div class="container utility__inner">
    <?php if ($liveSeason): ?>
      <a class="utility__season" href="<?= e(url('views/all_products.php', ['season' => $liveSeason['season_id']])) ?>">
        <span class="pill pill--sale"><?= (int) $liveSeason['discount_pct'] ?>% off</span>
        <strong><?= e($liveSeason['season_name']) ?></strong><span class="hide-sm">: <?= e(season_scope_label($liveSeason)) ?>, ends <?= e(date('j M', strtotime($liveSeason['ends_at']))) ?></span> →
      </a>
    <?php else: ?>
      <span><span class="pill pill--live">Official store</span> Genuine Hisense products with Ghana warranty</span>
    <?php endif; ?>
    <nav class="utility__links hide-sm" aria-label="Help">
      <a href="<?= e(url('views/trade/index.php')) ?>"><?= $tradeAccount && $tradeAccount['status'] === 'Approved' ? 'Trade portal' : 'Trade &amp; bulk buyers' ?></a>
      <a href="<?= e(url('views/account/my_account.php')) ?>">Track my order</a>
      <a href="tel:0302000000">Call 0302 000 000</a>
      <?php if (is_admin()): ?><a href="<?= e(url('views/admin/dashboard.php')) ?>">Admin dashboard</a><?php endif; ?>
    </nav>
  </div>
</div>

<header class="site-header" data-header>
  <div class="container site-header__inner">
    <details class="mnav" data-dismissable>
      <summary class="icon-btn" aria-label="Open menu"><?= $icon['menu'] ?></summary>
      <div class="mnav__panel">
        <p class="mnav__title">Shop by category</p>
        <ul>
          <?php foreach ($navCategories as $c): ?>
            <li><a href="<?= e(url('views/all_products.php', ['cat' => $c['cat_id']])) ?>"><img src="<?= e(category_image($c['cat_name'])) ?>" alt="" width="36" height="36"><?= e($c['cat_name']) ?></a></li>
          <?php endforeach; ?>
          <li><a class="is-deal" href="<?= e(url('views/all_products.php', ['deals' => 1, 'sort' => 'discount'])) ?>">🔥 Deals of the week</a></li>
        </ul>
        <p class="mnav__title">My account</p>
        <ul class="mnav__plain">
          <?php if (is_logged_in()): ?>
            <li><a href="<?= e(url('views/account/my_account.php')) ?>">Orders &amp; profile</a></li>
            <li><a href="<?= e(url('views/account/wishlist.php')) ?>">Wishlist</a></li>
            <li><a href="<?= e(url('views/account/service.php')) ?>">Warranty &amp; installation</a></li>
            <?php if (is_admin()): ?><li><a href="<?= e(url('views/admin/dashboard.php')) ?>">Admin dashboard</a></li><?php endif; ?>
            <li><a href="<?= e(url('logout.php')) ?>">Log out</a></li>
          <?php else: ?>
            <li><a href="<?= e(url('views/login.php')) ?>">Log in</a></li>
            <li><a href="<?= e(url('views/register.php')) ?>">Create an account</a></li>
          <?php endif; ?>
          <li><a href="<?= e(url('views/compare.php')) ?>">Compare products</a></li>
          <li><a href="<?= e(url('views/trade/index.php')) ?>">Trade portal (dealers &amp; businesses)</a></li>
        </ul>
      </div>
    </details>

    <a class="logo" href="<?= e(url('index.php')) ?>" aria-label="<?= e(APP_NAME) ?> home">
      <img src="<?= e(url('images/logo.png')) ?>" alt="Hisense" width="120" height="20">
      <span class="logo__tag">Ghana</span>
    </a>

    <nav class="mainnav" aria-label="Main">
      <ul>
        <li class="has-mega">
          <a href="<?= e(url('views/all_products.php')) ?>" aria-haspopup="true"><?= $icon['grid'] ?> All products <?= $icon['chevron'] ?></a>
          <div class="mega">
            <div class="container mega__inner">
              <div class="mega__grid">
                <?php foreach ($navCategories as $c): ?>
                  <a class="mega__item" href="<?= e(url('views/all_products.php', ['cat' => $c['cat_id']])) ?>">
                    <img src="<?= e(category_image($c['cat_name'])) ?>" alt="" width="64" height="64" loading="lazy">
                    <span><?= e($c['cat_name']) ?><small><?= (int) $c['product_count'] ?> products</small></span>
                  </a>
                <?php endforeach; ?>
              </div>
              <a class="mega__promo" href="<?= e(url('views/all_products.php', ['deals' => 1, 'sort' => 'discount'])) ?>">
                <img src="<?= e(url('images/categories/big-tv.png')) ?>" alt="" loading="lazy">
                <span class="mega__promo-copy"><small>Deals of the week</small><strong>Big savings on TVs, fridges and more</strong><em>Shop deals →</em></span>
              </a>
            </div>
          </div>
        </li>
        <?php foreach ($topCategories as $c): ?>
          <li><a href="<?= e(url('views/all_products.php', ['cat' => $c['cat_id']])) ?>"><?= e($c['cat_name']) ?></a></li>
        <?php endforeach; ?>
        <li><a class="mainnav__deal" href="<?= e(url('views/all_products.php', ['deals' => 1, 'sort' => 'discount'])) ?>">Deals</a></li>
      </ul>
    </nav>

    <div class="header-actions">
      <details class="search-pop" data-dismissable>
        <summary class="icon-btn" aria-label="Search"><?= $icon['search'] ?></summary>
        <div class="search-pop__panel">
          <form class="search" action="<?= e(url('views/search_results.php')) ?>" method="get" role="search">
            <label for="site-search" class="sr-only">Search products</label>
            <?= $icon['search'] ?>
            <input id="site-search" type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Search for TVs, fridges, air conditioners…" autocomplete="off" maxlength="100">
            <button class="btn" type="submit">Search</button>
          </form>
          <p class="search-pop__hints">Popular:
            <?php foreach (['55 inch TV', 'Mini LED', 'Side by side', 'Inverter AC', 'Chest freezer', 'Soundbar'] as $hint): ?>
              <a href="<?= e(url('views/search_results.php', ['q' => $hint])) ?>"><?= e($hint) ?></a>
            <?php endforeach; ?>
          </p>
        </div>
      </details>

      <?php if (is_admin()): ?>
        <a class="admin-btn" href="<?= e(url('views/admin/dashboard.php')) ?>" title="Admin dashboard">
          <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M4 13h6V4H4v9Zm0 7h6v-5H4v5Zm10 0h6v-9h-6v9Zm0-16v5h6V4h-6Z"/></svg>
          <span>Admin</span>
        </a>
      <?php endif; ?>
      <?php if (is_logged_in()): ?>
        <a class="icon-btn icon-btn--label" href="<?= e(url('views/account/my_account.php')) ?>" title="My account">
          <?= $icon['user'] ?><span class="hide-md"><?= e(explode(' ', (string) $_SESSION['customer_name'])[0]) ?></span>
        </a>
      <?php else: ?>
        <a class="icon-btn icon-btn--label" href="<?= e(url('views/login.php')) ?>" title="Log in"><?= $icon['user'] ?><span class="hide-md">Log in</span></a>
      <?php endif; ?>

      <a class="icon-btn cart-link hide-xs" href="<?= e(url('views/account/wishlist.php')) ?>" aria-label="Wishlist" title="Wishlist">
        <?= $icon['heart'] ?>
        <span class="cart-badge" data-wish-count <?= $wishCount ? '' : 'hidden' ?>><?= (int) $wishCount ?></span>
      </a>
      <a class="icon-btn cart-link" href="<?= e(url('views/cart.php')) ?>" aria-label="Cart">
        <?= $icon['cart'] ?>
        <span class="cart-badge" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= (int) $cartCount ?></span>
      </a>
    </div>
  </div>
</header>

<div class="toast-stack" aria-live="polite" data-toasts>
  <?php foreach (get_flashes() as $f): ?>
    <div class="toast toast--<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?><button type="button" class="toast__close" aria-label="Dismiss">×</button></div>
  <?php endforeach; ?>
</div>

<main id="main">
