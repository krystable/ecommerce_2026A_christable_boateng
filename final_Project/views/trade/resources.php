<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/TradeController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_trade();

$cat = max(0, (int) ($_GET['cat'] ?? 0));
$products = product_model()->get_products(['cat' => $cat], 'name', 500, 0);
$files = [];
foreach (get_all_resources_ctr() as $r) $files[$r['product_id']][] = $r;
$categories = get_all_categories_ctr();

$pageTitle = 'Trade · Product resources';
$tradeTab = 'resources';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/nav.php'; ?>
  <form class="admin-filters" method="get">
    <label class="sr-only" for="rcat">Category</label>
    <select id="rcat" name="cat" data-autosubmit>
      <option value="0">All categories</option>
      <?php foreach ($categories as $c): ?><option value="<?= (int) $c['cat_id'] ?>" <?= $cat === (int) $c['cat_id'] ? 'selected' : '' ?>><?= e($c['cat_name']) ?></option><?php endforeach; ?>
    </select>
    <noscript><button class="btn btn--small" type="submit">Filter</button></noscript>
  </form>
  <div class="panel">
    <div class="table-wrap">
      <table class="table table--cards">
        <thead><tr><th>Product</th><th>Category</th><th>Downloads</th></tr></thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td data-label="Product"><div class="bulk-item"><img src="<?= e(image_url($p['product_image'])) ?>" alt="" width="44" height="44" loading="lazy"><span><?= e($p['product_title']) ?><small class="muted">HSG-<?= str_pad((string) $p['product_id'], 5, '0', STR_PAD_LEFT) ?></small></span></div></td>
              <td data-label="Category"><?= e($p['cat_name']) ?></td>
              <td data-label="Downloads">
                <ul class="downloads downloads--compact">
                  <li><a href="<?= e(url('views/spec_sheet.php', ['id' => $p['product_id']])) ?>" target="_blank" rel="noopener"><span class="file-tag">PDF</span> Spec sheet</a></li>
                  <?php foreach ($files[$p['product_id']] ?? [] as $r): ?>
                    <li><a href="<?= e(url($r['file_path'])) ?>" target="_blank" rel="noopener" download><span class="file-tag">PDF</span> <?= e($r['title']) ?> <small class="muted"><?= e(file_size_label((int) $r['file_size'])) ?></small></a></li>
                  <?php endforeach; ?>
                  <li><a href="<?= e(image_url($p['product_image'])) ?>" download><span class="file-tag">IMG</span> Product photo</a></li>
                </ul>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
