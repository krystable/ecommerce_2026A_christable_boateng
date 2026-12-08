<?php
/** Adds an item to the cart. Redirects for normal forms, returns JSON for js/cart.js. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

ensure_session_customer_ctr();

require_post_with_csrf('views/all_products.php');

$productId = (int) ($_POST['product_id'] ?? 0);
unset($_SESSION['checkout_quote']); // back to shopping from the cart, not a trade quote
$qty       = min(99, max(1, (int) ($_POST['qty'] ?? 1)));

[$ok, $message] = add_to_cart_ctr($productId, $qty);

if (is_ajax()) {
    json_response(['ok' => $ok, 'message' => $message, 'count' => cart_count_ctr()], $ok ? 200 : 422);
}

flash($ok ? 'success' : 'error', $message);
if (!empty($_POST['buy_now']) && $ok) redirect('views/checkout.php');
redirect_back('views/cart.php');
