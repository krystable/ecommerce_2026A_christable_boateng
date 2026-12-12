<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/TradeController.php';

require_admin();

$resources = get_all_resources_ctr();
$products  = get_all_products_ctr();
usort($products, fn($a, $b) => strcmp($a['product_title'], $b['product_title']));
$old = $_SESSION['old'] ?? [];

$pageTitle  = 'Admin · Downloads';
$adminTab   = 'resources';
$adminTitle = 'Product downloads';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <form class="panel form form--wide" method="post" enctype="multipart/form-data" action="<?= e(url('actions/add_resource_action.php')) ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <h2>Upload a manual, brochure or certificate</h2>
    <p class="muted">Every product already has a printable spec sheet built from its specifications. Add PDFs here for anything extra. They appear on the product page and in the trade portal.</p>
    <div class="field-row">
      <div class="field">
        <label for="r_product">Product</label>
        <select id="r_product" name="product_id" required data-rule="required">
          <option value="">Choose…</option>
          <?php foreach ($products as $p): ?><option value="<?= (int) $p['product_id'] ?>" <?= ($old['product_id'] ?? '') === (string) $p['product_id'] ? 'selected' : '' ?>><?= e($p['product_title']) ?></option><?php endforeach; ?>
        </select>
        <small class="field__error"></small>
      </div>
      <div class="field">
        <label for="r_type">Type</label>
        <select id="r_type" name="resource_type" required data-rule="required">
          <?php foreach (trade_resource_types() as $t): ?><option <?= ($old['resource_type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="r_title">Title</label>
        <input id="r_title" name="title" required data-rule="required" maxlength="120" value="<?= e($old['title'] ?? '') ?>" placeholder="e.g. User manual (English)">
        <small class="field__error"></small>
      </div>
      <div class="field">
        <label for="resource_file">PDF file (max 10 MB)</label>
        <input id="resource_file" name="resource_file" type="file" accept="application/pdf" required>
      </div>
    </div>
    <button class="btn" type="submit">Upload</button>
  </form>

  <div class="panel">
    <h2>Uploaded files</h2>
    <?php if (!$resources): ?>
      <p class="muted">No files uploaded yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>File</th><th>Product</th><th>Type</th><th class="num">Size</th><th class="num"></th></tr></thead>
          <tbody>
            <?php foreach ($resources as $r): ?>
              <tr>
                <td data-label="File"><a href="<?= e(url($r['file_path'])) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a></td>
                <td data-label="Product"><?= e($r['product_title']) ?></td>
                <td data-label="Type"><?= e($r['resource_type']) ?></td>
                <td data-label="Size" class="num"><?= e(file_size_label((int) $r['file_size'])) ?></td>
                <td class="num actions">
                  <form method="post" action="<?= e(url('actions/delete_resource_action.php')) ?>" data-confirm="Delete “<?= e($r['title']) ?>”?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="resource_id" value="<?= (int) $r['resource_id'] ?>">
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
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
