<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_post_with_csrf('views/cart.php');

remove_from_cart_ctr((int) ($_POST['product_id'] ?? 0));

if (is_ajax()) {
    $t = cart_totals_ctr();
    json_response(['ok' => true, 'message' => 'Item removed.', 'count' => $t['count'], 'totals' => [
        'subtotal' => money($t['subtotal']), 'delivery' => $t['delivery'] > 0 ? money($t['delivery']) : 'FREE', 'total' => money($t['total']),
    ]]);
}

flash('success', 'Item removed from your cart.');
redirect('views/cart.php');
