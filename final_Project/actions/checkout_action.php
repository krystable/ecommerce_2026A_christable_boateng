<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_login();
require_post_with_csrf('views/checkout.php');

if (!checkout_basket_ctr()['items']) {
    flash('error', 'Your cart is empty.');
    redirect('views/cart.php');
}

[$shipping, $errors] = validate_shipping_input($_POST);
keep_old_input($_POST);

if ($errors) {
    foreach ($errors as $err) flash('error', $err);
    redirect('views/checkout.php');
}

clear_old_input();
$_SESSION['shipping'] = $shipping;
unset($_SESSION['pay_ref']);
redirect('views/payment.php');
