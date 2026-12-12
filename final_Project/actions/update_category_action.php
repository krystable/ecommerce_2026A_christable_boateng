<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/category.php');

$id   = (int) ($_POST['cat_id'] ?? 0);
$name = trim((string) ($_POST['cat_name'] ?? ''));

if (!get_category_ctr($id)) {
    flash('error', 'Category not found.');
} elseif ($err = validate_taxonomy_name($name)) {
    flash('error', $err);
    redirect('views/admin/category.php', ['edit' => $id]);
} elseif (category_name_taken_ctr($name, $id)) {
    flash('error', "Another category is already called “{$name}”.");
    redirect('views/admin/category.php', ['edit' => $id]);
} else {
    update_category_ctr($id, $name);
    flash('success', 'Category updated.');
}
redirect('views/admin/category.php');
