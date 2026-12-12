<?php
// AI declaration: see controllers/ServiceController.php (after-sales).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ServiceController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/account/service.php');

$cid = (int) current_customer_id();
[$d, $errors] = validate_warranty_input($cid, $_POST);
if ($errors) {
    keep_old_input($_POST);
    foreach ($errors as $err) flash('error', $err);
    header('Location: ' . url('views/account/service.php') . '#warranty');
    exit;
}
clear_old_input();
register_warranty_ctr($cid, $d);
flash('success', $d['order_id'] ? 'Warranty registered and verified against your order.' : 'Warranty registered. We will verify it within 2 working days.');
header('Location: ' . url('views/account/service.php') . '#my-warranties');
exit;
