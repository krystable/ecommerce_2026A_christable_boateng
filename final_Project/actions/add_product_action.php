<?php
// AI declaration: see controllers/ProductController.php (catalogue).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/product.php');
keep_old_input($_POST);

[$data, $errors] = validate_product_input($_POST);

if (!$errors) {
    try {
        $data['image'] = handle_image_upload('product_image', 'products', 3_000_000);
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }
}

if ($errors) {
    foreach ($errors as $err) flash('error', $err);
    redirect('views/admin/product.php', ['new' => 1]);
}

$id = add_product_ctr($data);
clear_old_input();
flash('success', "Product “{$data['title']}” added.");
redirect('views/admin/product.php');
