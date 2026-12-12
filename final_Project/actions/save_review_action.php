<?php
// AI declaration: see controllers/ReviewController.php (reviews, wishlist and compare).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ReviewController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/all_products.php');

[$d, $errors] = validate_review_input($_POST);
if ($errors) {
    keep_old_input($_POST);
    foreach ($errors as $err) flash('error', $err);
} else {
    clear_old_input();
    save_review_ctr((int) current_customer_id(), $d);
    flash('success', 'Thank you! Your review is now live.');
}
header('Location: ' . url('views/single_product.php', ['id' => $d['product_id']]) . '#reviews');
exit;
