<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/account/delete_account.php');

$id = (int) current_customer_id();

if (is_admin()) {
    flash('error', 'Administrator accounts can’t be deleted from the storefront.');
    redirect('views/account/my_account.php');
}
if (!verify_customer_password_ctr($id, (string) ($_POST['password'] ?? ''))) {
    flash('error', 'Password is incorrect — your account was not deleted.');
    redirect('views/account/delete_account.php');
}
if (($_POST['confirm'] ?? '') !== 'DELETE') {
    flash('error', 'Type DELETE to confirm.');
    redirect('views/account/delete_account.php');
}

$customer = get_customer_ctr($id);
delete_customer_ctr($id);
delete_uploaded_image($customer['customer_image'] ?? null);

$_SESSION = [];
session_regenerate_id(true);
flash('success', 'Your account has been deleted. We’re sorry to see you go.');
redirect('index.php');
