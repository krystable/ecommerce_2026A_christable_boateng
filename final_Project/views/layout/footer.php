<?php
// AI declaration: see views/layout/header.php (storefront pages and shared layout).
$footerCategories = $navCategories ?? get_all_categories_ctr();
?>
</main>

<section class="assurance" aria-label="Why shop with us">
  <div class="container assurance__grid">
    <div><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7zM7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm11 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg>
      <strong>Nationwide delivery</strong><span>Free on orders over <?= e(money(FREE_DELIVERY_THRESHOLD)) ?></span></div>
    <div><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" d="M12 3 4 6v6c0 4.5 3.4 8.2 8 9 4.6-.8 8-4.5 8-9V6l-8-3Zm-3.5 9 2.5 2.5L16 9.5"/></svg>
      <strong>Official warranty</strong><span>Up to 2 years on every product</span></div>
    <div><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" d="M7 3h10a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Zm4 15h2"/></svg>
      <strong>Pay your way</strong><span>MoMo, Telecel Cash, AT Money or card</span></div>
    <div><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="m14.7 6.3 3 3M4 20l4.5-1 9.6-9.6a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z"/></svg>
      <strong>Free installation</strong><span>On split ACs and 65"+ wall-mounted TVs</span></div>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-top">
    <div class="container footer-top__inner">
      <div class="footer-social">
        <h3>Follow us</h3>
        <ul class="socials">
          <li><a href="https://www.instagram.com/" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor"/></svg></a></li>
          <li><a href="https://www.facebook.com/" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21h3.1Z"/></svg></a></li>
          <li><a href="https://x.com/" target="_blank" rel="noopener" aria-label="X"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.8 3.5h3l-6.6 7.5 7.8 9.5h-6.1l-4.8-5.9-5.5 5.9H2.6l7.1-8L2.2 3.5h6.2l4.3 5.4 5.1-5.4Zm-1 15.3h1.7L7.4 5.1H5.6l11.2 13.7Z"/></svg></a></li>
          <li><a href="https://www.youtube.com/" target="_blank" rel="noopener" aria-label="YouTube"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8ZM10 15V9l5.2 3L10 15Z"/></svg></a></li>
          <li><a href="https://www.tiktok.com/" target="_blank" rel="noopener" aria-label="TikTok"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16.6 3h-3.1v12.2a2.7 2.7 0 1 1-2.7-2.7c.3 0 .5 0 .8.1V9.4a5.8 5.8 0 1 0 5 5.8V9a7.4 7.4 0 0 0 4.3 1.4V7.3A4.3 4.3 0 0 1 16.6 3Z"/></svg></a></li>
        </ul>
      </div>
      <a class="footer-help" href="tel:0302000000">
        <span class="footer-help__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg></span>
        <span><strong>Need help choosing?</strong><small>Talk to a Hisense product expert: <span class="nowrap">0302 000 000</span></small></span>
      </a>
    </div>
  </div>

  <div class="container">
    <form class="newsletter" data-newsletter novalidate>
      <h2>Get the latest Hisense deals and launches</h2>
      <div class="newsletter__row">
        <label class="sr-only" for="nl-email">Email address</label>
        <input id="nl-email" type="email" name="email" placeholder="Enter your email address" autocomplete="email">
        <button type="submit" name="channel" value="email">Subscribe</button>
      </div>
      <div class="newsletter__row">
        <span class="newsletter__prefix">GH +233</span>
        <label class="sr-only" for="nl-phone">WhatsApp number</label>
        <input id="nl-phone" type="tel" name="phone" placeholder="WhatsApp number" inputmode="tel" autocomplete="tel-national">
        <button type="submit" name="channel" value="whatsapp">Subscribe</button>
      </div>
      <label class="newsletter__consent">
        <input type="checkbox" name="consent">
        <span>I agree to receive offers from the <?= e(APP_NAME) ?> and can unsubscribe at any time.</span>
      </label>
    </form>

    <div class="footer-cols">
      <details class="fcol" open data-fcol>
        <summary>Customer service</summary>
        <dl class="fcol__contact">
          <dt>Service hours</dt><dd>Monday to Saturday, 8am to 6pm</dd>
          <dt>Phone</dt><dd><a href="tel:0302000000">0302 000 000</a></dd>
          <dt>Email</dt><dd>care@hisense-ghana.test</dd>
          <dt>Showroom</dt><dd>Spintex Road, Accra</dd>
        </dl>
      </details>
      <details class="fcol" open data-fcol>
        <summary>Shop</summary>
        <ul>
          <?php foreach (array_slice($footerCategories, 0, 8) as $c): ?>
            <li><a href="<?= e(url('views/all_products.php', ['cat' => $c['cat_id']])) ?>"><?= e($c['cat_name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </details>
      <details class="fcol" open data-fcol>
        <summary>My account</summary>
        <ul>
          <li><a href="<?= e(url('views/account/my_account.php')) ?>">Track my order</a></li>
          <li><a href="<?= e(url('views/account/wishlist.php')) ?>">Wishlist</a></li>
          <li><a href="<?= e(url('views/account/service.php')) ?>">Register warranty / book installation</a></li>
          <li><a href="<?= e(url('views/compare.php')) ?>">Compare products</a></li>
          <li><a href="<?= e(url('views/trade/index.php')) ?>">Trade portal for businesses</a></li>
          <?php if (!is_logged_in()): ?>
            <li><a href="<?= e(url('views/login.php')) ?>">Log in</a></li>
            <li><a href="<?= e(url('views/register.php')) ?>">Create account</a></li>
          <?php endif; ?>
          <li><a href="<?= e(url('views/all_products.php', ['deals' => 1, 'sort' => 'discount'])) ?>">Deals of the week</a></li>
        </ul>
      </details>
      <details class="fcol" open data-fcol>
        <summary>Pay &amp; delivery</summary>
        <ul>
          <li>Free delivery over <?= e(money(FREE_DELIVERY_THRESHOLD)) ?></li>
          <li>Up to 2 years official warranty</li>
          <li>Cash on delivery in Greater Accra &amp; Ashanti</li>
          <li>Free installation on split ACs</li>
        </ul>
        <div class="pay-chips" aria-label="Accepted payments">
          <span>MTN MoMo</span><span>Telecel Cash</span><span>AT Money</span><span>Visa</span><span>Mastercard</span>
        </div>
      </details>
    </div>
  </div>

  <div class="footer-bottom">
    <div class="container footer-bottom__inner">
      <img src="<?= e(url('images/logo.png')) ?>" alt="Hisense" width="130" height="22">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All prices in Ghana Cedis (GHS).</span>
      <span>E-commerce course project. Product photos from hisense.com.gh; prices are sample figures.</span>
    </div>
  </div>
</footer>

<div class="compare-bar" data-compare-bar hidden>
  <div class="container compare-bar__inner">
    <strong>Compare</strong>
    <ul class="compare-bar__items" data-compare-items></ul>
    <span class="muted small" data-compare-hint>Pick up to 4</span>
    <a class="btn btn--small" href="<?= e(url('views/compare.php')) ?>" data-compare-go>Compare now</a>
    <button class="link-btn" type="button" data-compare-clear>Clear</button>
  </div>
</div>

<script src="<?= e(asset('js/validate.js')) ?>" defer></script>
<script src="<?= e(asset('js/cart.js')) ?>" defer></script>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<script src="<?= e(asset('js/shop.js')) ?>" defer></script>
</body>
</html>
<?php clear_old_input(); ?>
