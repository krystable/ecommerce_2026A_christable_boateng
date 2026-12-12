<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/brand.php');

$id = (int) ($_POST['brand_id'] ?? 0);
$brand = get_brand_ctr($id);
if (!$brand) {
    flash('error', 'Brand not found.');
} else {
    try {
        delete_brand_ctr($id);
        flash('success', "Brand “{$brand['brand_name']}” deleted.");
    } catch (PDOException $e) {
        flash('error', 'This brand still has products. Move or delete those products first.');
    }
}
redirect('views/admin/brand.php');
