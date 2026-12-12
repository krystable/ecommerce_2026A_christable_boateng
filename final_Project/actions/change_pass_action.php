<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/account/change_pass.php');

$id      = (int) current_customer_id();
$current = (string) ($_POST['current_password'] ?? '');
$new     = (string) ($_POST['new_password'] ?? '');
$confirm = (string) ($_POST['confirm_password'] ?? '');

if (!verify_customer_password_ctr($id, $current)) {
    flash('error', 'Your current password is incorrect.');
} elseif (!password_is_strong($new)) {
    flash('error', 'New password must be at least 8 characters with upper and lower case letters, a number and a symbol.');
} elseif ($new !== $confirm) {
    flash('error', 'New passwords do not match.');
} elseif ($new === $current) {
    flash('error', 'Choose a password different from your current one.');
} else {
    change_password_ctr($id, $new);
    session_regenerate_id(true);
    flash('success', 'Password changed successfully.');
    redirect('views/account/my_account.php');
}
redirect('views/account/change_pass.php');
