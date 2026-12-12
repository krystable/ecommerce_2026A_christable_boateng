<?php
// AI declaration: see views/layout/header.php (storefront pages and shared layout).
/** Product card partial. Expects $p (product row with brand_name, cat_name). */
require_once __DIR__ . '/../../controllers/WishlistController.php';
require_once __DIR__ . '/ui.php';

$inStock = (int) $p['product_stock'] > 0;
$off     = discount_percent($p);
$link    = url('views/single_product.php', ['id' => $p['product_id']]);
$saved   = in_wishlist((int) $p['product_id']);
?>
<article class="card">
  <a class="card__media" href="<?= e($link) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(image_url($p['product_image'])) ?>" alt="" loading="lazy" width="400" height="400">
    <span class="card__badges">
      <?php if ($off): ?><span class="badge badge--sale">-<?= $off ?>%</span><?php endif; ?>
      <?php if (!empty($p['season_name'])): ?><span class="badge badge--season"><?= e($p['season_name']) ?></span><?php endif; ?>
      <?php if (!empty($p['is_featured'])): ?><span class="badge badge--dark">Top pick</span><?php endif; ?>
      <?php if (!$inStock): ?><span class="badge badge--muted">Sold out</span><?php elseif ((int) $p['product_stock'] <= 5): ?><span class="badge badge--warn">Only <?= (int) $p['product_stock'] ?> left</span><?php endif; ?>
    </span>
  </a>
  <form class="wish-form" method="post" action="<?= e(url('actions/toggle_wishlist_action.php')) ?>" data-wishlist>
    <?= csrf_field() ?>
    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
    <button class="wish-btn<?= $saved ? ' is-saved' : '' ?>" type="submit" aria-pressed="<?= $saved ? 'true' : 'false' ?>" aria-label="<?= $saved ? 'Remove from' : 'Save to' ?> wishlist: <?= e($p['product_title']) ?>" title="<?= $saved ? 'Saved to wishlist' : 'Save to wishlist' ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" d="M12 20.5s-7.5-4.6-9.2-9.3C1.6 7.8 3.8 4.5 7.2 4.5c2 0 3.6 1.1 4.8 2.8 1.2-1.7 2.8-2.8 4.8-2.8 3.4 0 5.6 3.3 4.4 6.7-1.7 4.7-9.2 9.3-9.2 9.3Z"/></svg>
    </button>
  </form>
  <div class="card__body">
    <p class="card__meta"><?= e($p['brand_name']) ?> · <?= e($p['cat_name']) ?></p>
    <h3 class="card__title"><a href="<?= e($link) ?>"><?= e($p['product_title']) ?></a></h3>
    <p class="card__rating">
      <?php if ((int) $p['review_count'] > 0): ?>
        <?= stars_html((float) $p['avg_rating']) ?> <span><?= e(number_format((float) $p['avg_rating'], 1)) ?> <span class="muted">(<?= (int) $p['review_count'] ?>)</span></span>
      <?php else: ?>
        <span class="muted">No reviews yet</span>
      <?php endif; ?>
    </p>
    <p class="card__perk"><?= (float) $p['product_price'] >= FREE_DELIVERY_THRESHOLD ? '✓ Free delivery' : '✓ Delivery in 1–5 days' ?></p>
    <div class="card__foot">
      <p class="price">
        <strong><?= e(money($p['product_price'])) ?></strong>
        <?php if ($off): ?><s><?= e(money($p['product_old_price'])) ?></s><?php endif; ?>
      </p>
      <form method="post" action="<?= e(url('actions/add_to_cart_action.php')) ?>" data-add-to-cart>
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
        <input type="hidden" name="qty" value="1">
        <button class="cart-btn" type="submit" <?= $inStock ? '' : 'disabled' ?> aria-label="<?= $inStock ? 'Add ' . e($p['product_title']) . ' to cart' : 'Out of stock' ?>" title="<?= $inStock ? 'Add to cart' : 'Out of stock' ?>">
          <svg class="cart-btn__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.2 11.2a1.5 1.5 0 0 0 1.5 1.3h8.9a1.5 1.5 0 0 0 1.5-1.2L21 8H6.2M9 21h.01M18 21h.01"/></svg>
          <svg class="cart-btn__done" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="m5 12 5 5 9-10"/></svg>
        </button>
      </form>
    </div>
    <div class="card__quick">
      <a class="btn btn--small btn--outline" href="<?= e($link) ?>">Details</a>
      <form method="post" action="<?= e(url('actions/add_to_cart_action.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
        <input type="hidden" name="qty" value="1">
        <input type="hidden" name="buy_now" value="1">
        <button class="btn btn--small btn--dark" type="submit" <?= $inStock ? '' : 'disabled' ?>>Buy</button>
      </form>
      <label class="compare-toggle" title="Add to compare">
        <input type="checkbox" data-compare value="<?= (int) $p['product_id'] ?>" data-title="<?= e($p['product_title']) ?>" data-image="<?= e(image_url($p['product_image'])) ?>">
        <span>Compare</span>
      </label>
    </div>
  </div>
</article>
