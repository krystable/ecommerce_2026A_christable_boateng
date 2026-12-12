<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/category.php');

$id = (int) ($_POST['cat_id'] ?? 0);
$cat = get_category_ctr($id);
if (!$cat) {
    flash('error', 'Category not found.');
} else {
    try {
        delete_category_ctr($id);
        flash('success', "Category “{$cat['cat_name']}” deleted.");
    } catch (PDOException $e) {
        flash('error', 'This category still has products. Move or delete those products first.');
    }
}
redirect('views/admin/category.php');
