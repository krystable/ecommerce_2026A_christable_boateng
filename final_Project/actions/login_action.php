<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_post_with_csrf('views/login.php');

$email    = trim((string) ($_POST['customer_email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
keep_old_input(['customer_email' => $email]);

// 5 failed logins lock the form for 5 minutes.
$attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'until' => 0];
if ($attempts['until'] > time()) {
    flash('error', 'Too many failed attempts. Please wait a few minutes and try again.');
    redirect('views/login.php');
}

if (!preg_match(RX_EMAIL, $email) || $password === '') {
    flash('error', 'Enter your email and password.');
    redirect('views/login.php');
}

$customer = login_customer_ctr($email, $password);
if (!$customer) {
    $attempts['count']++;
    if ($attempts['count'] >= 5) $attempts = ['count' => 0, 'until' => time() + 300];
    $_SESSION['login_attempts'] = $attempts;
    log_error('Failed login', ['email' => $email]);
    flash('error', 'Incorrect email or password.');
    redirect('views/login.php');
}

unset($_SESSION['login_attempts']);
clear_old_input();
start_customer_session($customer);
merge_guest_cart_ctr((int) $customer['customer_id']);
flash('success', 'Welcome back, ' . $customer['customer_name'] . '!');

$next = $_SESSION['after_login'] ?? null;
unset($_SESSION['after_login']);
if ($next && str_starts_with($next, '/')) { header('Location: ' . $next); exit; }
redirect((int) $customer['user_role'] === ROLE_ADMIN ? 'views/admin/dashboard.php' : 'index.php');
