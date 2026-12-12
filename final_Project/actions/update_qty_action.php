<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_post_with_csrf('views/cart.php');

$productId = (int) ($_POST['product_id'] ?? 0);
$qty       = (int) ($_POST['qty'] ?? 1);

[$ok, $message] = update_cart_qty_ctr($productId, $qty);

if (is_ajax()) {
    $t = cart_totals_ctr();
    $line = null;
    foreach (get_cart_ctr() as $item) {
        if ((int) $item['product_id'] === $productId) $line = $item;
    }
    json_response([
        'ok'      => $ok,
        'message' => $message,
        'count'   => $t['count'],
        'qty'     => $line ? (int) $line['qty'] : 0,
        'line'    => $line ? money($line['line_total']) : null,
        'totals'  => [
            'subtotal' => money($t['subtotal']),
            'delivery' => $t['delivery'] > 0 ? money($t['delivery']) : 'FREE',
            'total'    => money($t['total']),
        ],
    ]);
}

flash($ok ? 'success' : 'error', $message);
redirect('views/cart.php');
