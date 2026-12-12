<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/payment.php');

$shipping = $_SESSION['shipping'] ?? null;
if (!$shipping) {
    flash('error', 'Please confirm your delivery details first.');
    redirect('views/checkout.php');
}

try {
    $orderId = create_order_ctr((int) current_customer_id(), $shipping, 'Cash on delivery', '', null);
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
    redirect('views/payment.php');
}

unset($_SESSION['shipping'], $_SESSION['pay_ref']);
redirect('views/payment_success.php', ['order' => $orderId]);
