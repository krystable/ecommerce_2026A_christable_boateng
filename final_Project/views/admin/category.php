<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

require_admin();

$categories = get_all_categories_ctr();
$editing    = isset($_GET['edit']) ? get_category_ctr((int) $_GET['edit']) : null;

$pageTitle = 'Admin · Categories';
$adminTab  = 'category';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <div class="admin-split">
    <form class="panel form" method="post" action="<?= e(url($editing ? 'actions/update_category_action.php' : 'actions/add_category_action.php')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <h2><?= $editing ? 'Edit category' : 'Add a category' ?></h2>
      <?php if ($editing): ?><input type="hidden" name="cat_id" value="<?= (int) $editing['cat_id'] ?>"><?php endif; ?>
      <div class="field">
        <label for="cat_name">Category name</label>
        <input id="cat_name" name="cat_name" required data-rule="taxonomy" maxlength="100" value="<?= e($editing['cat_name'] ?? '') ?>" placeholder="e.g. Dishwashers">
        <small class="field__error"></small>
      </div>
      <div class="btn-row">
        <button class="btn" type="submit"><?= $editing ? 'Save changes' : 'Add category' ?></button>
        <?php if ($editing): ?><a class="btn btn--ghost" href="<?= e(url('views/admin/category.php')) ?>">Cancel</a><?php endif; ?>
      </div>
    </form>

    <div class="panel">
      <h2>All categories (<?= count($categories) ?>)</h2>
      <p class="muted small">A category or brand can only be deleted once it has no products.</p>
      <table class="table table--cards">
        <thead><tr><th>Name</th><th class="num">Products</th><th class="num">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr class="<?= $editing && (int) $editing['cat_id'] === (int) $c['cat_id'] ? 'is-editing' : '' ?>">
              <td data-label="Name"><strong><?= e($c['cat_name']) ?></strong></td>
              <td data-label="Products" class="num"><a href="<?= e(url('views/admin/product.php', ['cat' => $c['cat_id']])) ?>"><?= (int) $c['product_count'] ?></a></td>
              <td class="num actions">
                <a class="btn btn--small btn--outline" href="<?= e(url('views/admin/category.php', ['edit' => $c['cat_id']])) ?>">Edit</a>
                <form method="post" action="<?= e(url('actions/delete_category_action.php')) ?>" data-confirm="Delete category “<?= e($c['cat_name']) ?>”?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="cat_id" value="<?= (int) $c['cat_id'] ?>">
                  <button class="btn btn--small btn--danger-ghost" type="submit" <?= (int) $c['product_count'] > 0 ? 'disabled title="Move or delete its products first"' : '' ?>>Delete</button>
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
