<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

require_admin();

$brands  = get_all_brands_ctr();
$editing = isset($_GET['edit']) ? get_brand_ctr((int) $_GET['edit']) : null;

$pageTitle = 'Admin · Brands';
$adminTab  = 'brand';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <div class="admin-split">
    <form class="panel form" method="post" action="<?= e(url($editing ? 'actions/update_brand_action.php' : 'actions/add_brand_action.php')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <h2><?= $editing ? 'Edit brand' : 'Add a brand' ?></h2>
      <?php if ($editing): ?><input type="hidden" name="brand_id" value="<?= (int) $editing['brand_id'] ?>"><?php endif; ?>
      <div class="field">
        <label for="brand_name">Brand name</label>
        <input id="brand_name" name="brand_name" required data-rule="taxonomy" maxlength="100" value="<?= e($editing['brand_name'] ?? '') ?>" placeholder="e.g. Hisense ULED">
        <small class="field__error"></small>
      </div>
      <div class="btn-row">
        <button class="btn" type="submit"><?= $editing ? 'Save changes' : 'Add brand' ?></button>
        <?php if ($editing): ?><a class="btn btn--ghost" href="<?= e(url('views/admin/brand.php')) ?>">Cancel</a><?php endif; ?>
      </div>
    </form>

    <div class="panel">
      <h2>All brands (<?= count($brands) ?>)</h2>
      <p class="muted small">A category or brand can only be deleted once it has no products.</p>
      <table class="table table--cards">
        <thead><tr><th>Name</th><th class="num">Products</th><th class="num">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($brands as $b): ?>
            <tr class="<?= $editing && (int) $editing['brand_id'] === (int) $b['brand_id'] ? 'is-editing' : '' ?>">
              <td data-label="Name"><strong><?= e($b['brand_name']) ?></strong></td>
              <td data-label="Products" class="num"><a href="<?= e(url('views/admin/product.php', ['brand' => $b['brand_id']])) ?>"><?= (int) $b['product_count'] ?></a></td>
              <td class="num actions">
                <a class="btn btn--small btn--outline" href="<?= e(url('views/admin/brand.php', ['edit' => $b['brand_id']])) ?>">Edit</a>
                <form method="post" action="<?= e(url('actions/delete_brand_action.php')) ?>" data-confirm="Delete brand “<?= e($b['brand_name']) ?>”?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="brand_id" value="<?= (int) $b['brand_id'] ?>">
                  <button class="btn btn--small btn--danger-ghost" type="submit" <?= (int) $b['product_count'] > 0 ? 'disabled title="Move or delete its products first"' : '' ?>>Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
