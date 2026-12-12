<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TradeController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/trade/index.php');

[$d, $errors] = validate_trade_application($_POST);
if (!$errors && ($err = apply_trade_ctr((int) current_customer_id(), $d))) $errors[] = $err;
if ($errors) {
    keep_old_input($_POST);
    foreach ($errors as $e) flash('error', $e);
    redirect('views/trade/index.php');
}
clear_old_input();
flash('success', 'Application received. Our trade team reviews applications within 2 working days.');
redirect('views/trade/index.php');
