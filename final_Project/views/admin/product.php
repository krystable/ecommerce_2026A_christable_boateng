<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

require_admin();

$editing    = isset($_GET['edit']) ? get_product_ctr((int) $_GET['edit']) : null;
$showForm   = $editing || isset($_GET['new']);
$categories = get_all_categories_ctr();
$brands     = get_all_brands_ctr();
[$af, $asort, $products] = $showForm ? [[], '', []] : admin_products_ctr($_GET);

$v = function (string $field, string $productKey = '') use ($editing): string {
    if (isset($_SESSION['old'][$field])) return e($_SESSION['old'][$field]);
    return e($editing[$productKey ?: $field] ?? '');
};

$pageTitle = 'Admin · Products';
$adminTab  = 'product';
$adminTitle = $editing ? 'Edit product' : (isset($_GET['new']) ? 'Add a product' : 'Products');
$adminActions = $showForm ? '' : '<a class="btn" href="' . e(url('views/admin/product.php', ['new' => 1])) . '">+ Add product</a>';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <?php if ($showForm): ?>
    <form class="panel form form--wide" method="post" enctype="multipart/form-data"
          action="<?= e(url($editing ? 'actions/update_product_action.php' : 'actions/add_product_action.php')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="panel__head">
        <h2><?= $editing ? e($editing['product_title']) : 'Product details' ?></h2>
        <a href="<?= e(url('views/admin/product.php')) ?>">← Back to products</a>
      </div>
      <?php if ($editing): ?><input type="hidden" name="product_id" value="<?= (int) $editing['product_id'] ?>"><?php endif; ?>

      <div class="field">
        <label for="product_title">Title</label>
        <input id="product_title" name="product_title" required data-rule="title" maxlength="200" value="<?= $v('product_title') ?>" placeholder='e.g. Hisense 55" A6 Series 4K UHD Smart TV'>
        <small class="field__error"></small>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="product_cat">Category</label>
          <?php $selCat = $_SESSION['old']['product_cat'] ?? ($editing['product_cat'] ?? ''); ?>
          <select id="product_cat" name="product_cat" required data-rule="required">
            <option value="">Choose…</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['cat_id'] ?>" <?= (string) $selCat === (string) $c['cat_id'] ? 'selected' : '' ?>><?= e($c['cat_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="field__error"></small>
        </div>
        <div class="field">
          <label for="product_brand">Brand</label>
          <?php $selBrand = $_SESSION['old']['product_brand'] ?? ($editing['product_brand'] ?? ''); ?>
          <select id="product_brand" name="product_brand" required data-rule="required">
            <option value="">Choose…</option>
            <?php foreach ($brands as $b): ?>
              <option value="<?= (int) $b['brand_id'] ?>" <?= (string) $selBrand === (string) $b['brand_id'] ? 'selected' : '' ?>><?= e($b['brand_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="field__error"></small>
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="product_price">Price (GH₵)</label>
          <input id="product_price" name="product_price" required data-rule="price" inputmode="decimal" value="<?= $v('product_price', 'own_price') ?>" placeholder="4599.00">
          <small class="field__error"></small>
        </div>
        <div class="field">
          <label for="product_old_price">Was price (optional)</label>
          <input id="product_old_price" name="product_old_price" inputmode="decimal" value="<?= $v('product_old_price', 'own_old_price') ?>" placeholder="Shows a discount badge">
          <small class="field__hint">Fill this in to mark the product down. Sales seasons apply on top automatically.</small>
          <small class="field__error"></small>
        </div>
      </div>
      <?php if ($editing && $editing['season_name']): ?>
        <p class="note note--season">Live now: <strong><?= e($editing['season_name']) ?></strong> brings this product to <strong><?= e(money($editing['product_price'])) ?></strong> until <?= e(date('j M, g:ia', strtotime($editing['season_ends_at']))) ?>.
          <a href="<?= e(url('views/admin/seasons.php')) ?>">Manage seasons</a></p>
      <?php endif; ?>
      <div class="field-row">
        <div class="field">
          <label for="product_stock">Stock quantity</label>
          <input id="product_stock" name="product_stock" required data-rule="integer" inputmode="numeric" value="<?= $v('product_stock') ?: '10' ?>">
          <small class="field__error"></small>
        </div>
      </div>
      <div class="field">
        <label for="product_desc">Description</label>
        <textarea id="product_desc" name="product_desc" rows="5" maxlength="5000"><?= $v('product_desc') ?></textarea>
      </div>
      <div class="field">
        <label for="product_keywords">Search keywords</label>
        <input id="product_keywords" name="product_keywords" maxlength="255" value="<?= $v('product_keywords') ?>" placeholder="tv 4k smart 55 inch">
        <small class="field__hint">Space-separated words that shoppers might search for.</small>
      </div>
      <div class="field">
        <label for="product_specs">Key specifications <span class="muted">(optional)</span></label>
        <textarea id="product_specs" name="product_specs" rows="6" maxlength="3000" placeholder="Screen size: 55 inches&#10;Resolution: 4K UHD&#10;Energy rating: A+"><?= $v('product_specs') ?></textarea>
        <small class="field__hint">One per line as <code>Label: value</code>. Shown on the product page, in Compare and on the printable spec sheet.</small>
      </div>
      <div class="field-row field-row--center">
        <div class="field">
          <label for="product_image">Product image <?= $editing ? '<span class="muted">(leave empty to keep current)</span>' : '' ?></label>
          <input id="product_image" name="product_image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-rule="image">
          <small class="field__hint">JPG, PNG, WEBP or GIF, up to 10 MB. Large images are resized automatically.</small>
          <small class="field__error"></small>
        </div>
        <?php if ($editing): ?>
          <img class="thumb thumb--lg" src="<?= e(image_url($editing['product_image'])) ?>" alt="Current image">
        <?php endif; ?>
      </div>
      <?php $feat = isset($_SESSION['old']) ? !empty($_SESSION['old']['is_featured']) : !empty($editing['is_featured']); ?>
      <label class="check"><input type="checkbox" name="is_featured" value="1" <?= $feat ? 'checked' : '' ?>> Show in “Top picks” on the home page</label>

      <div class="btn-row">
        <button class="btn btn--large" type="submit"><?= $editing ? 'Save changes' : 'Add product' ?></button>
        <a class="btn btn--large btn--ghost" href="<?= e(url('views/admin/product.php')) ?>">Cancel</a>
      </div>
    </form>
  <?php else: ?>
    <div class="panel">
      <form class="admin-filters" method="get" action="<?= e(url('views/admin/product.php')) ?>">
        <label class="sr-only" for="aq">Search products</label>
        <input id="aq" type="search" name="q" value="<?= e($af['q']) ?>" placeholder="Search by name or keyword…">
        <label class="sr-only" for="acat">Category</label>
        <select id="acat" name="cat" data-autosubmit>
          <option value="">All categories</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['cat_id'] ?>" <?= (int) $af['cat'] === (int) $c['cat_id'] ? 'selected' : '' ?>><?= e($c['cat_name']) ?></option><?php endforeach; ?>
        </select>
        <label class="sr-only" for="abrand">Brand</label>
        <select id="abrand" name="brand" data-autosubmit>
          <option value="">All brands</option>
          <?php foreach ($brands as $b): ?><option value="<?= (int) $b['brand_id'] ?>" <?= (int) $af['brand'] === (int) $b['brand_id'] ? 'selected' : '' ?>><?= e($b['brand_name']) ?></option><?php endforeach; ?>
        </select>
        <label class="sr-only" for="asort">Sort</label>
        <select id="asort" name="sort" data-autosubmit>
          <?php foreach (['newest' => 'Newest first', 'name' => 'Name A–Z', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'stock' => 'Stock: lowest first'] as $k => $label): ?>
            <option value="<?= $k ?>" <?= $asort === $k ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
        <label class="check check--inline"><input type="checkbox" name="low" value="1" <?= $af['stock_max'] !== '' ? 'checked' : '' ?> data-autosubmit> Low stock only</label>
        <label class="check check--inline"><input type="checkbox" name="discounted" value="1" <?= $af['deals'] ? 'checked' : '' ?> data-autosubmit> On sale only</label>
        <button class="btn btn--small" type="submit">Filter</button>
        <?php if ($af['q'] !== '' || $af['cat'] || $af['brand'] || $af['stock_max'] !== '' || $af['deals']): ?>
          <a class="small" href="<?= e(url('views/admin/product.php')) ?>">Clear</a>
        <?php endif; ?>
      </form>

      <p class="muted small"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></p>

      <?php if ($products): ?>
      <form id="bulk-discount" class="bulk-bar" method="post" action="<?= e(url('actions/discount_products_action.php')) ?>" data-bulk>
        <?= csrf_field() ?>
        <input type="hidden" name="return" value="<?= e(http_build_query(array_intersect_key($_GET, array_flip(['q', 'cat', 'brand', 'sort', 'low', 'discounted'])))) ?>">
        <div class="bulk-bar__label">
          <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8ZM7.5 7.5h.01"/></svg>
          <span><strong>Discount</strong> <span class="muted" data-bulk-count>Tick products below</span></span>
        </div>
        <label class="bulk-bar__pct"><span class="sr-only">Percent off</span><input type="number" name="percent" min="1" max="90" step="1" placeholder="10" inputmode="numeric"><span>% off</span></label>
        <button class="btn btn--small" type="submit" name="mode" value="apply" data-bulk-btn disabled>Apply discount</button>
        <button class="btn btn--small btn--outline" type="submit" name="mode" value="clear" data-bulk-btn disabled>Remove discount</button>
        <p class="bulk-bar__hint muted small">Takes the % off each product’s list price and shows the list price as “was”. Tip: filter by category or brand first, then tick all.</p>
      </form>
      <?php endif; ?>

      <?php if (!$products): ?>
        <div class="empty"><h3>No products match</h3><p><a href="<?= e(url('views/admin/product.php')) ?>">Clear the filters</a> or <a href="<?= e(url('views/admin/product.php', ['new' => 1])) ?>">add a product</a>.</p></div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th class="table__check"><input type="checkbox" data-select-all aria-label="Select all products"></th><th></th><th>Product</th><th>Category</th><th>Brand</th><th class="num">Price</th><th class="num">Stock</th><th class="num">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($products as $p): $pOff = discount_percent($p); ?>
              <tr>
                <td class="table__check" data-label="Select"><input type="checkbox" name="product_ids[]" value="<?= (int) $p['product_id'] ?>" form="bulk-discount" data-select-item aria-label="Select <?= e($p['product_title']) ?>"></td>
                <td class="table__thumb"><img class="thumb" src="<?= e(image_url($p['product_image'])) ?>" alt="" width="56" height="56" loading="lazy"></td>
                <td data-label="Product" class="table__title">
                  <a href="<?= e(url('views/single_product.php', ['id' => $p['product_id']])) ?>"><?= e($p['product_title']) ?></a>
                  <span class="table__tags">
                    <?php if ($p['is_featured']): ?><span class="tag tag--accent">Top pick</span><?php endif; ?>
                    <?php if ($pOff): ?><span class="tag tag--sale">-<?= $pOff ?>%</span><?php endif; ?>
                    <?php if ($p['season_name']): ?><span class="tag tag--season" title="Sales season price"><?= e($p['season_name']) ?></span><?php endif; ?>
                  </span>
                </td>
                <td data-label="Category"><?= e($p['cat_name']) ?></td>
                <td data-label="Brand"><?= e($p['brand_name']) ?></td>
                <td data-label="Price" class="num"><?= e(money($p['product_price'])) ?><?php if ($pOff): ?><br><s class="muted small"><?= e(money($p['product_old_price'])) ?></s><?php endif; ?></td>
                <td data-label="Stock" class="num"><span class="stock-pill <?= (int) $p['product_stock'] === 0 ? 'is-out' : ((int) $p['product_stock'] <= LOW_STOCK_LEVEL ? 'is-low' : '') ?>"><?= (int) $p['product_stock'] ?></span></td>
                <td class="num actions">
                  <a class="btn btn--small btn--outline" href="<?= e(url('views/admin/product.php', ['edit' => $p['product_id']])) ?>">Edit</a>
                  <form method="post" action="<?= e(url('actions/delete_product_action.php')) ?>" data-confirm="Delete “<?= e($p['product_title']) ?>”? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                    <button class="btn btn--small btn--danger-ghost" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
