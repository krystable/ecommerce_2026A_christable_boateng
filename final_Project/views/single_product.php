<?php
// AI declaration: see views/layout/header.php (storefront pages and shared layout).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/ReviewController.php';
require_once __DIR__ . '/../controllers/WishlistController.php';
require_once __DIR__ . '/../controllers/TradeController.php';
require_once __DIR__ . '/layout/ui.php';

$product = get_product_ctr((int) ($_GET['id'] ?? 0));
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    include __DIR__ . '/layout/header.php';
    echo '<div class="container page"><div class="empty"><h1>Product not found</h1><p>It may have been removed. <a href="' . e(url('views/all_products.php')) . '">Browse all products</a>.</p></div></div>';
    include __DIR__ . '/layout/footer.php';
    exit;
}

$related = get_related_products_ctr((int) $product['product_id'], (int) $product['product_cat']);
$stock   = (int) $product['product_stock'];
$off     = discount_percent($product);
$pid     = (int) $product['product_id'];
$reviews = get_product_reviews_ctr($pid);
$breakdown = rating_breakdown_ctr($pid);
$myReview  = is_logged_in() ? get_my_review_ctr($pid, (int) current_customer_id()) : null;
$specs     = product_specs($product);
$resources = get_product_resources_ctr($pid);
$saved     = in_wishlist($pid);
$rv = fn(string $k, string $fallback = '') => e($_SESSION['old'][$k] ?? ($myReview[$k] ?? $fallback));

$pageTitle = $product['product_title'];
include __DIR__ . '/layout/header.php';
?>

<div class="container page">
  <nav class="breadcrumbs" aria-label="Breadcrumb">
    <a href="<?= e(url('index.php')) ?>">Home</a> <span>/</span>
    <a href="<?= e(url('views/all_products.php', ['cat' => $product['product_cat']])) ?>"><?= e($product['cat_name']) ?></a> <span>/</span>
    <span aria-current="page"><?= e($product['product_title']) ?></span>
  </nav>

  <div class="pdp">
    <div class="pdp__media">
      <?php if ($off): ?><span class="badge badge--sale badge--lg">-<?= $off ?>%</span><?php endif; ?>
      <img src="<?= e(image_url($product['product_image'])) ?>" alt="<?= e($product['product_title']) ?>" width="800" height="800">
    </div>

    <div class="pdp__info">
      <p class="pdp__brand">
        <a href="<?= e(url('views/all_products.php', ['brand' => $product['product_brand']])) ?>"><?= e($product['brand_name']) ?></a>
        <span>SKU HSG-<?= str_pad((string) $product['product_id'], 5, '0', STR_PAD_LEFT) ?></span>
      </p>
      <h1><?= e($product['product_title']) ?></h1>
      <a class="pdp__rating" href="#reviews" data-open-tab="t-reviews">
        <?php if ((int) $product['review_count'] > 0): ?>
          <?= stars_html((float) $product['avg_rating']) ?>
          <strong><?= e(number_format((float) $product['avg_rating'], 1)) ?></strong>
          <span><?= (int) $product['review_count'] ?> review<?= (int) $product['review_count'] === 1 ? '' : 's' ?></span>
        <?php else: ?>
          <?= stars_html(0) ?> <span>Be the first to review</span>
        <?php endif; ?>
      </a>

      <div class="pdp__price">
        <strong><?= e(money($product['product_price'])) ?></strong>
        <?php if ($off): ?>
          <s><?= e(money($product['product_old_price'])) ?></s>
          <span class="save">You save <?= e(money((float) $product['product_old_price'] - (float) $product['product_price'])) ?></span>
        <?php endif; ?>
      </div>
      <?php if (!empty($product['season_name'])): ?>
        <a class="pdp__season" href="<?= e(url('views/all_products.php', ['season' => $product['season_id']])) ?>">
          <span class="pill pill--sale">Sale</span> <span><strong><?= e($product['season_name']) ?></strong> price, ends <?= e(date('j M, g:ia', strtotime($product['season_ends_at']))) ?></span>
        </a>
      <?php endif; ?>

      <p class="stock <?= $stock > 5 ? 'stock--ok' : ($stock > 0 ? 'stock--low' : 'stock--out') ?>">
        <?= $stock > 5 ? 'In stock, ready to ship' : ($stock > 0 ? "Only {$stock} left in stock" : 'Out of stock') ?>
      </p>

      <?php if ($stock > 0): ?>
        <form class="pdp__buy" method="post" action="<?= e(url('actions/add_to_cart_action.php')) ?>" data-add-to-cart>
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
          <div class="qty-stepper" data-qty-stepper>
            <button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
            <label class="sr-only" for="qty">Quantity</label>
            <input id="qty" type="number" name="qty" value="1" min="1" max="<?= min(99, $stock) ?>" inputmode="numeric">
            <button type="button" data-step="1" aria-label="Increase quantity">+</button>
          </div>
          <button class="btn btn--large btn--grow" type="submit">Add to cart</button>
          <button class="btn btn--large btn--dark btn--grow" type="submit" name="buy_now" value="1" data-no-ajax>Buy now</button>
        </form>
      <?php endif; ?>
      <div class="pdp__secondary">
        <form method="post" action="<?= e(url('actions/toggle_wishlist_action.php')) ?>" data-wishlist>
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= $pid ?>">
          <button class="link-btn wish-link<?= $saved ? ' is-saved' : '' ?>" type="submit" aria-pressed="<?= $saved ? 'true' : 'false' ?>">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" d="M12 20.5s-7.5-4.6-9.2-9.3C1.6 7.8 3.8 4.5 7.2 4.5c2 0 3.6 1.1 4.8 2.8 1.2-1.7 2.8-2.8 4.8-2.8 3.4 0 5.6 3.3 4.4 6.7-1.7 4.7-9.2 9.3-9.2 9.3Z"/></svg>
            <span data-wish-label><?= $saved ? 'Saved to wishlist' : 'Save to wishlist' ?></span>
          </button>
        </form>
        <label class="compare-toggle compare-toggle--inline">
          <input type="checkbox" data-compare value="<?= $pid ?>" data-title="<?= e($product['product_title']) ?>" data-image="<?= e(image_url($product['product_image'])) ?>">
          <span>Compare</span>
        </label>
        <a class="link-btn" href="<?= e(url('views/spec_sheet.php', ['id' => $pid])) ?>" target="_blank" rel="noopener">Spec sheet (PDF)</a>
      </div>

      <ul class="pdp__assure">
        <li><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7zM7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm11 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg>
          <span><strong><?= (float) $product['product_price'] >= FREE_DELIVERY_THRESHOLD ? 'Free delivery' : 'Delivery ' . e(money(DELIVERY_FEE)) ?></strong> Accra and Kumasi in 1–2 days, other regions 3–5 days</span></li>
        <li><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" d="M12 3 4 6v6c0 4.5 3.4 8.2 8 9 4.6-.8 8-4.5 8-9V6l-8-3Zm-3.5 9 2.5 2.5L16 9.5"/></svg>
          <span><strong>Official warranty</strong> 2-year Hisense Ghana warranty card in the box</span></li>
        <li><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" d="M7 3h10a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Zm4 15h2"/></svg>
          <span><strong>Pay your way</strong> MTN MoMo, Telecel Cash, AT Money, Visa, Mastercard, or cash on delivery in Greater Accra &amp; Ashanti</span></li>
      </ul>
    </div>
  </div>

  <section class="pdp-tabs" data-tabs>
    <div class="tabs" role="tablist" aria-label="Product information">
      <button type="button" role="tab" id="t-overview" aria-controls="p-overview" aria-selected="true" class="is-active">Overview</button>
      <button type="button" role="tab" id="t-details" aria-controls="p-details" aria-selected="false">Details</button>
      <button type="button" role="tab" id="t-reviews" aria-controls="p-reviews" aria-selected="false">Reviews (<?= count($reviews) ?>)</button>
      <button type="button" role="tab" id="t-delivery" aria-controls="p-delivery" aria-selected="false">Delivery &amp; installation</button>
    </div>
    <div class="tab-panel" role="tabpanel" id="p-overview" aria-labelledby="t-overview">
      <p><?= nl2br(e($product['product_desc'] ?: 'No description yet.')) ?></p>
    </div>
    <div class="tab-panel" role="tabpanel" id="p-details" aria-labelledby="t-details" data-hide>
      <dl class="spec">
        <?php foreach ($specs as $label => $value): ?>
          <div><dt><?= is_int($label) ? 'Feature' : e($label) ?></dt><dd><?= e($value) ?></dd></div>
        <?php endforeach; ?>
        <div><dt>Brand</dt><dd><?= e($product['brand_name']) ?></dd></div>
        <div><dt>Category</dt><dd><?= e($product['cat_name']) ?></dd></div>
        <div><dt>SKU</dt><dd>HSG-<?= str_pad((string) $product['product_id'], 5, '0', STR_PAD_LEFT) ?></dd></div>
        <div><dt>Warranty</dt><dd>2 years (Hisense Ghana)</dd></div>
        <div><dt>Availability</dt><dd><?= $stock > 0 ? $stock . ' in stock' : 'Out of stock' ?></dd></div>
      </dl>
      <h3 class="downloads__title">Downloads</h3>
      <ul class="downloads">
        <li><a href="<?= e(url('views/spec_sheet.php', ['id' => $pid])) ?>" target="_blank" rel="noopener"><span class="file-tag">PDF</span> Spec sheet <small>Printable, always up to date</small></a></li>
        <?php foreach ($resources as $r): ?>
          <li><a href="<?= e(url($r['file_path'])) ?>" target="_blank" rel="noopener" download><span class="file-tag">PDF</span> <?= e($r['title']) ?> <small><?= e($r['resource_type']) ?> · <?= e(file_size_label((int) $r['file_size'])) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="tab-panel" role="tabpanel" id="p-reviews" aria-labelledby="t-reviews" data-hide>
      <div class="reviews" id="reviews">
        <div class="reviews__summary">
          <p class="reviews__score"><?= e(number_format((float) $product['avg_rating'], 1)) ?><small>/5</small></p>
          <?= stars_html((float) $product['avg_rating'], 'stars--lg') ?>
          <p class="muted"><?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?></p>
          <ul class="reviews__bars">
            <?php $max = max(1, max($breakdown)); foreach ($breakdown as $star => $n): ?>
              <li><span><?= $star ?>★</span><span class="bar"><span style="width: <?= round($n / $max * 100) ?>%"></span></span><span><?= $n ?></span></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="reviews__list">
          <?php if (is_logged_in()): ?>
            <form class="review-form" method="post" action="<?= e(url('actions/save_review_action.php')) ?>" data-validate novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="product_id" value="<?= $pid ?>">
              <h3><?= $myReview ? 'Edit your review' : 'Write a review' ?></h3>
              <fieldset class="star-input">
                <legend>Your rating</legend>
                <?php $cur = (int) ($_SESSION['old']['rating'] ?? ($myReview['rating'] ?? 0)); for ($s = 5; $s >= 1; $s--): ?>
                  <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>" <?= $cur === $s ? 'checked' : '' ?> required>
                  <label for="star<?= $s ?>" title="<?= $s ?> star<?= $s === 1 ? '' : 's' ?>"><span class="sr-only"><?= $s ?> star<?= $s === 1 ? '' : 's' ?></span></label>
                <?php endfor; ?>
              </fieldset>
              <div class="field">
                <label for="review_title">Title</label>
                <input id="review_title" name="review_title" required data-rule="required" maxlength="100" value="<?= $rv('review_title') ?>" placeholder="Sum it up in a few words">
                <small class="field__error"></small>
              </div>
              <div class="field">
                <label for="review_body">Your review</label>
                <textarea id="review_body" name="review_body" rows="4" required data-rule="required" minlength="10" maxlength="2000" placeholder="What did you like or dislike? How was delivery and setup?"><?= $rv('review_body') ?></textarea>
                <small class="field__error"></small>
              </div>
              <button class="btn" type="submit"><?= $myReview ? 'Update review' : 'Post review' ?></button>
            </form>
          <?php else: ?>
            <p class="notice"><a href="<?= e(url('views/login.php')) ?>">Log in</a> to rate and review this product.</p>
          <?php endif; ?>

          <?php if (!$reviews): ?>
            <p class="muted">No reviews yet. Tell other shoppers what you think.</p>
          <?php endif; ?>
          <?php foreach ($reviews as $r): ?>
            <article class="review">
              <header>
                <?= stars_html((float) $r['rating']) ?>
                <strong><?= e($r['review_title']) ?></strong>
              </header>
              <p><?= nl2br(e($r['review_body'])) ?></p>
              <footer class="muted small">
                <?= e($r['customer_name']) ?>, <?= e($r['customer_city']) ?> · <?= e(date('j M Y', strtotime($r['created_at']))) ?>
                <?php if ($r['verified']): ?><span class="tag tag--ok">Verified purchase</span><?php endif; ?>
                <?php if (is_admin() || (int) $r['customer_id'] === (int) current_customer_id()): ?>
                  <form class="inline-form" method="post" action="<?= e(url('actions/delete_review_action.php')) ?>" data-confirm="Delete this review?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
                    <button class="link-btn danger" type="submit">Delete</button>
                  </form>
                <?php endif; ?>
              </footer>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="tab-panel" role="tabpanel" id="p-delivery" aria-labelledby="t-delivery" data-hide>
      <p>We deliver to all 16 regions. Orders over <?= e(money(FREE_DELIVERY_THRESHOLD)) ?> ship free; smaller orders pay a flat <?= e(money(DELIVERY_FEE)) ?>. Split air conditioners and wall-mounted TVs 65" and above include free installation.</p>
      <p>If an item arrives damaged, tell us within 7 days and we will replace it.</p>
      <?php if (preg_match('/\b(tv|television|laser|air condition|washing|washer|cooker|dishwasher)/i', $product['product_title'])): ?>
        <p><strong>Installation:</strong> after your order arrives, book a Hisense technician from <em>My account → Warranty &amp; installation</em>. Pick a date and a morning or afternoon visit.</p>
      <?php endif; ?>
      <p><strong>Warranty:</strong> register the serial number in your account to activate the 2-year Hisense Ghana warranty.</p>
    </div>
  </section>

  <?php if ($related): ?>
    <section class="section">
      <div class="section__head"><h2>You may also like</h2></div>
      <div class="product-grid">
        <?php foreach ($related as $p) include __DIR__ . '/layout/product_card.php'; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
