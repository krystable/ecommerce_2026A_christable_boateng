<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/product.php');

$id = (int) ($_POST['product_id'] ?? 0);
$product = get_product_ctr($id);

if (!$product) {
    flash('error', 'Product not found.');
} elseif (product_has_orders_ctr($id)) {
    flash('error', 'This product appears in customer orders, so it can’t be deleted. Set its stock to 0 to hide it from sale instead.');
} else {
    delete_product_ctr($id);
    delete_uploaded_image($product['product_image']);
    flash('success', "Product “{$product['product_title']}” deleted.");
}
redirect('views/admin/product.php');
