<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/category.php');

$name = trim((string) ($_POST['cat_name'] ?? ''));
if ($err = validate_taxonomy_name($name)) {
    flash('error', $err);
} elseif (category_name_taken_ctr($name)) {
    flash('error', "A category called “{$name}” already exists.");
} else {
    add_category_ctr($name);
    flash('success', "Category “{$name}” added.");
}
redirect('views/admin/category.php');
