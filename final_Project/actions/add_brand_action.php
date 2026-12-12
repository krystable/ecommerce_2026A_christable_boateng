<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/brand.php');

$name = trim((string) ($_POST['brand_name'] ?? ''));
if ($err = validate_taxonomy_name($name)) {
    flash('error', $err);
} elseif (brand_name_taken_ctr($name)) {
    flash('error', "A brand called “{$name}” already exists.");
} else {
    add_brand_ctr($name);
    flash('success', "Brand “{$name}” added.");
}
redirect('views/admin/brand.php');
