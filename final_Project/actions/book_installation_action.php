<?php
// AI declaration: see controllers/ServiceController.php (after-sales).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ServiceController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/account/service.php');

$cid = (int) current_customer_id();
[$d, $errors] = validate_installation_input($cid, $_POST);
if ($errors) {
    keep_old_input($_POST);
    foreach ($errors as $err) flash('error', $err);
    header('Location: ' . url('views/account/service.php') . '#installation');
    exit;
}
clear_old_input();
book_installation_ctr($cid, $d);
flash('success', 'Installation requested for ' . date('l j M', strtotime($d['preferred_date'])) . '. We will call to confirm the time.');
header('Location: ' . url('views/account/service.php') . '#my-installations');
exit;
