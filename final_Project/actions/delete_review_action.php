<?php
// AI declaration: see controllers/ReviewController.php (reviews, wishlist and compare).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ReviewController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/all_products.php');

$productId = delete_review_ctr((int) ($_POST['review_id'] ?? 0), (int) current_customer_id(), is_admin());
flash($productId ? 'success' : 'error', $productId ? 'Review deleted.' : 'You can only delete your own reviews.');
redirect_back('views/all_products.php');
