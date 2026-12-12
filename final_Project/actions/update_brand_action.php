<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/brand.php');

$id   = (int) ($_POST['brand_id'] ?? 0);
$name = trim((string) ($_POST['brand_name'] ?? ''));

if (!get_brand_ctr($id)) {
    flash('error', 'Brand not found.');
} elseif ($err = validate_taxonomy_name($name)) {
    flash('error', $err);
    redirect('views/admin/brand.php', ['edit' => $id]);
} elseif (brand_name_taken_ctr($name, $id)) {
    flash('error', "Another brand is already called “{$name}”.");
    redirect('views/admin/brand.php', ['edit' => $id]);
} else {
    update_brand_ctr($id, $name);
    flash('success', 'Brand updated.');
}
redirect('views/admin/brand.php');
