<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/product.php');

$id = (int) ($_POST['product_id'] ?? 0);
$existing = get_product_ctr($id);
if (!$existing) {
    flash('error', 'Product not found.');
    redirect('views/admin/product.php');
}

[$data, $errors] = validate_product_input($_POST);
$data['image'] = $existing['product_image'];

if (!$errors) {
    try {
        $newImage = handle_image_upload('product_image', 'products', 3_000_000);
        if ($newImage) {
            delete_uploaded_image($existing['product_image']);
            $data['image'] = $newImage;
        }
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }
}

if ($errors) {
    foreach ($errors as $err) flash('error', $err);
    redirect('views/admin/product.php', ['edit' => $id]);
}

update_product_ctr($id, $data);
flash('success', "Product “{$data['title']}” updated.");
redirect('views/admin/product.php');
