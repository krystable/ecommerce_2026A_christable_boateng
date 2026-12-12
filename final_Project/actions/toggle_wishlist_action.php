<?php
// AI declaration: see controllers/ReviewController.php (reviews, wishlist and compare).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/WishlistController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

ensure_session_customer_ctr();
if (!is_logged_in()) {
    if (is_ajax()) json_response(['ok' => false, 'login' => url('views/login.php'), 'message' => 'Log in to save items to your wishlist.'], 401);
    $ref = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    $_SESSION['after_login'] = ($ref['path'] ?? url('index.php')) . (isset($ref['query']) ? '?' . $ref['query'] : '');
    flash('info', 'Log in to save items to your wishlist.');
    redirect('views/login.php');
}
require_post_with_csrf('views/account/wishlist.php');

$productId = (int) ($_POST['product_id'] ?? 0);
$want = isset($_POST['want']) ? $_POST['want'] === '1' : null;
[$saved, $message] = toggle_wishlist_ctr((int) current_customer_id(), $productId, $want);

if (is_ajax()) {
    json_response(['ok' => true, 'saved' => $saved, 'message' => $message, 'count' => count(wishlist_model()->get_ids((int) current_customer_id()))]);
}
flash('success', $message);
redirect_back('views/account/wishlist.php');
