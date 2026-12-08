<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$categories = get_all_categories_ctr();
$deals      = get_deal_products_ctr(10);
$maxOff     = $deals ? max(array_map('discount_percent', $deals)) : 0;
$featured   = get_featured_products_ctr(8);
$newest     = get_products_page_ctr([], 'newest', 1, 4)['items'];

// Tabbed "best sellers": the five biggest categories, eight products each.
$tabCats = $categories;
usort($tabCats, fn($a, $b) => (int) $b['product_count'] <=> (int) $a['product_count']);
$tabCats = array_slice($tabCats, 0, 5);
$tabProducts = [];
foreach ($tabCats as $c) $tabProducts[$c['cat_id']] = get_category_products_ctr((int) $c['cat_id'], 8);

// Category ids by name for promo links (falls back to the full catalogue).
$catLink = function (string $needle) use ($categories): string {
    foreach ($categories as $c) {
        if (stripos($c['cat_name'], $needle) !== false) return url('views/all_products.php', ['cat' => $c['cat_id']]);
    }
    return url('views/all_products.php');
};

// Deals end at midnight on Sunday (Accra time).
$dealsEnd = new DateTime('next monday 00:00');

$bodyClass = 'is-home';
include __DIR__ . '/layout/header.php';
?>

<section class="hero" data-carousel aria-roledescription="carousel" aria-label="Featured promotions">
  <div class="hero__track">
    <article class="hero__slide is-active" aria-roledescription="slide" aria-label="1 of 3">
      <img src="<?= e(url('images/banners/hero-uledx.jpg')) ?>" alt="Hisense ULED X Mini-LED TV: scenario-driven visual solution" width="1792" height="798" fetchpriority="high">
      <div class="hero__cta hero__cta--left">
        <a class="btn btn--large btn--light" href="<?= e(url('views/search_results.php', ['q' => 'mini led'])) ?>">Shop Mini-LED TVs</a>
      </div>
    </article>
    <article class="hero__slide" aria-roledescription="slide" aria-label="2 of 3">
      <img src="<?= e(url('images/banners/hero-range.jpg')) ?>" alt="Hisense: simply the best. TVs, refrigerators, washing machines, air conditioners and kitchen appliances" width="1792" height="798" loading="lazy">
      <div class="hero__cta hero__cta--left">
        <a class="btn btn--large" href="<?= e(url('views/all_products.php')) ?>">Explore the range</a>
      </div>
    </article>
    <article class="hero__slide hero__slide--html" aria-roledescription="slide" aria-label="3 of 3">
      <div class="container hero__html">
        <div class="hero__copy">
          <p class="eyebrow">Deals of the week</p>
          <h2>Upgrade your home.<br><span><?= $maxOff ? 'Save up to ' . $maxOff . '%.' : 'Prices you will love.' ?></span></h2>
          <p>Fridges, TVs and washing machines at our best prices of the season, delivered across all 16 regions.</p>
          <a class="btn btn--large btn--dark" href="<?= e(url('views/all_products.php', ['deals' => 1, 'sort' => 'discount'])) ?>">Shop the deals</a>
        </div>
        <div class="hero__art" aria-hidden="true">
          <img src="<?= e(url('images/products/fridge-605-cross.jpg')) ?>" alt="" loading="lazy">
          <img src="<?= e(url('images/products/tv-65-qled.jpg')) ?>" alt="" loading="lazy">
          <img src="<?= e(url('images/products/washer-12-front.jpg')) ?>" alt="" loading="lazy">
        </div>
      </div>
    </article>
  </div>
  <button class="hero__nav hero__nav--prev" type="button" data-prev aria-label="Previous slide">‹</button>
  <button class="hero__nav hero__nav--next" type="button" data-next aria-label="Next slide">›</button>
  <div class="hero__dots" role="tablist" aria-label="Choose slide">
    <?php for ($i = 0; $i < 3; $i++): ?>
      <button type="button" role="tab" data-dot="<?= $i ?>" aria-label="Slide <?= $i + 1 ?>" class="<?= $i === 0 ? 'is-active' : '' ?>"><span></span></button>
    <?php endfor; ?>
  </div>
</section>

<div class="store-strip">
  <div class="container">
    <span class="pill pill--live">Official store</span>
    <strong>Hisense Ghana Online Store</strong><span class="hide-sm">: TVs, Cooling and Home Appliances</span>
  </div>
</div>

<?php if ($liveSeason): $seasonUrl = url('views/all_products.php', ['season' => $liveSeason['season_id']]); ?>
<section class="section container">
  <div class="season-band">
    <div class="season-band__copy">
      <p class="eyebrow eyebrow--hot">Sales season · <?= e(season_scope_label($liveSeason)) ?></p>
      <h2><?= e($liveSeason['season_name']) ?> <span><?= (int) $liveSeason['discount_pct'] ?>% off</span></h2>
      <?php if ($liveSeason['season_tagline']): ?><p><?= e($liveSeason['season_tagline']) ?></p><?php endif; ?>
    </div>
    <div class="countdown countdown--light" data-countdown="<?= e(date(DATE_ATOM, strtotime($liveSeason['ends_at']))) ?>" aria-label="Sale ends in">
      <span class="countdown__label">Ends in</span>
      <span><b data-d>0</b><small>days</small></span>
      <span><b data-h>00</b><small>hrs</small></span>
      <span><b data-m>00</b><small>min</small></span>
      <span><b data-s>00</b><small>sec</small></span>
    </div>
    <a class="btn btn--large btn--light" href="<?= e($seasonUrl) ?>">Shop the sale</a>
  </div>
</section>
<?php endif; ?>

<section class="section container">
  <h2 class="section__title">Shop by category</h2>
  <div class="cat-grid">
    <?php foreach ($categories as $c): ?>
      <a class="cat-tile" href="<?= e(url('views/all_products.php', ['cat' => $c['cat_id']])) ?>">
        <img src="<?= e(category_image($c['cat_name'])) ?>" alt="" loading="lazy" width="96" height="96">
        <span><?= e($c['cat_name']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($deals): ?>
<section class="section container">
  <div class="deals">
    <div class="deals__head">
      <div>
        <p class="eyebrow eyebrow--hot">Limited time</p>
        <h2>Deals of the week</h2>
      </div>
      <div class="countdown" data-countdown="<?= e($dealsEnd->format(DATE_ATOM)) ?>" aria-label="Deals end in">
        <span class="countdown__label">Ends in</span>
        <span><b data-d>0</b><small>days</small></span>
        <span><b data-h>00</b><small>hrs</small></span>
        <span><b data-m>00</b><small>min</small></span>
        <span><b data-s>00</b><small>sec</small></span>
      </div>
      <a class="link-arrow" href="<?= e(url('views/all_products.php', ['deals' => 1, 'sort' => 'discount'])) ?>">All deals →</a>
    </div>
    <div class="rail" data-rail>
      <button class="rail__btn rail__btn--prev" type="button" data-rail-prev aria-label="Scroll left">‹</button>
      <div class="rail__track">
        <?php foreach ($deals as $p) include __DIR__ . '/layout/product_card.php'; ?>
      </div>
      <button class="rail__btn rail__btn--next" type="button" data-rail-next aria-label="Scroll right">›</button>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section container">
  <div class="bento">
    <a class="bento__tile bento__tile--tv" href="<?= e($catLink('tele')) ?>">
      <span class="bento__copy"><small>ULED &amp; QLED</small><strong>Every seat is the best seat.</strong><em>Shop TVs →</em></span>
      <img src="<?= e(url('images/categories/big-tv.png')) ?>" alt="" loading="lazy">
    </a>
    <a class="bento__tile bento__tile--fridge" href="<?= e($catLink('refrig')) ?>">
      <span class="bento__copy"><small>Refrigeration</small><strong>Fresh for longer.</strong><em>Shop fridges →</em></span>
      <img src="<?= e(url('images/categories/big-home.png')) ?>" alt="" loading="lazy">
    </a>
    <a class="bento__tile bento__tile--ac" href="<?= e($catLink('air')) ?>">
      <span class="bento__copy"><small>Inverter ACs</small><strong>Cool, quiet, efficient.</strong><em>Shop ACs →</em></span>
      <img src="<?= e(url('images/categories/big-ac.png')) ?>" alt="" loading="lazy">
    </a>
    <a class="bento__tile bento__tile--phone" href="<?= e($catLink('phone')) ?>">
      <span class="bento__copy"><small>Smartphones</small><strong>Big screens, bigger batteries.</strong><em>Shop phones →</em></span>
      <img src="<?= e(url('images/categories/big-phone.png')) ?>" alt="" loading="lazy">
    </a>
  </div>
</section>

<section class="section container" data-tabs>
  <h2 class="section__title">Best sellers in Ghana this month</h2>
  <div class="tabs tabs--center" role="tablist" aria-label="Best sellers by category">
    <?php foreach ($tabCats as $i => $c): ?>
      <button type="button" role="tab" id="tab-<?= (int) $c['cat_id'] ?>" aria-controls="panel-<?= (int) $c['cat_id'] ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" class="<?= $i === 0 ? 'is-active' : '' ?>"><?= e($c['cat_name']) ?></button>
    <?php endforeach; ?>
  </div>
  <?php foreach ($tabCats as $i => $c): ?>
    <div class="tab-panel" role="tabpanel" id="panel-<?= (int) $c['cat_id'] ?>" aria-labelledby="tab-<?= (int) $c['cat_id'] ?>" <?= $i === 0 ? '' : 'data-hide' ?>>
      <div class="product-grid">
        <?php foreach ($tabProducts[$c['cat_id']] as $p) include __DIR__ . '/layout/product_card.php'; ?>
      </div>
      <p class="center"><a class="btn btn--outline" href="<?= e(url('views/all_products.php', ['cat' => $c['cat_id']])) ?>">View all <?= e(strtolower($c['cat_name'])) ?></a></p>
    </div>
  <?php endforeach; ?>
</section>

<section class="container">
  <a class="ad-banner" href="<?= e($catLink('air')) ?>">
    <img src="<?= e(url('images/ad_banner.gif')) ?>" alt="Beat the heat: inverter air conditioners that use up to 50% less power. Shop ACs." width="1200" height="300" loading="lazy">
  </a>
</section>

<section class="section container">
  <div class="section__head">
    <h2>Top picks</h2>
    <a class="link-arrow" href="<?= e(url('views/all_products.php')) ?>">Shop all →</a>
  </div>
  <div class="product-grid">
    <?php foreach ($featured as $p) include __DIR__ . '/layout/product_card.php'; ?>
  </div>
</section>

<section class="section container">
  <div class="section__head">
    <h2>Just landed</h2>
    <a class="link-arrow" href="<?= e(url('views/all_products.php', ['sort' => 'newest'])) ?>">See more →</a>
  </div>
  <div class="product-grid">
    <?php foreach ($newest as $p) include __DIR__ . '/layout/product_card.php'; ?>
  </div>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
