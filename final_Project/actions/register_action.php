<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_post_with_csrf('views/register.php');
keep_old_input($_POST);

[$data, $errors] = validate_customer_input($_POST, true);

$image = null;
if (!$errors) {
    try {
        $image = handle_image_upload('customer_image', 'customers');
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }
}

if ($errors) {
    foreach ($errors as $err) flash('error', $err);
    redirect('views/register.php');
}

$id = register_customer_ctr($data, $image);
clear_old_input();

start_customer_session(get_customer_ctr($id));
merge_guest_cart_ctr($id);
flash('success', 'Welcome to Hisense Ghana, ' . $data['name'] . '! Your account is ready.');

$next = $_SESSION['after_login'] ?? null;
unset($_SESSION['after_login']);
if ($next) { header('Location: ' . $next); exit; }
redirect('index.php');
