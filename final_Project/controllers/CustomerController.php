<?php
/*
 * AI declaration: Accounts: login, registration and profile
 *
 * AI Contribution: 5%
 * Independent Contribution: 95%
 *
 * AI-assisted sections:
 * - Tightened the name and city rules during the final security review, so
 *   names made only of spaces, dots or dashes are rejected.
 *
 * Independently developed:
 * - Registration and login, including password hashing and the lockout
 *   after 5 failed attempts.
 * - Edit profile, change password and delete account.
 * - Form validation in PHP and in the browser (validate.js).
 * - The login and registration pages.
 *
 * This declaration also covers:
 *   classes/CustomerClass.php, actions/login_action.php,
 *   actions/register_action.php, actions/change_pass_action.php,
 *   actions/edit_account_action.php, actions/delete_account_action.php,
 *   logout.php, views/login.php, views/register.php,
 *   views/account/change_pass.php, views/account/edit_account.php,
 *   views/account/delete_account.php, js/validate.js
 */
require_once __DIR__ . '/../classes/CustomerClass.php';

const RX_NAME     = '/^(?=(?:[^\p{L}]*\p{L}){2})\p{L}[\p{L}\' .-]{1,99}$/u';
const RX_EMAIL    = '/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/';
const RX_PASSWORD = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/';
const RX_PHONE    = '/^(\+233|0)[235][0-9]{8}$/';
const RX_PLACE    = '/^(?=(?:[^\p{L}]*\p{L}){2})\p{L}[\p{L}\' .-]{1,29}$/u';

function customer_model(): CustomerClass
{
    static $m = null;
    return $m ??= new CustomerClass();
}

function validate_customer_input(array $in, bool $withPassword, ?int $exceptId = null): array
{
    $d = [
        'name'    => trim((string) ($in['customer_name'] ?? '')),
        'email'   => strtolower(trim((string) ($in['customer_email'] ?? ''))),
        'country' => trim((string) ($in['customer_country'] ?? 'Ghana')),
        'city'    => trim((string) ($in['customer_city'] ?? '')),
        'contact' => preg_replace('/[\s-]/', '', (string) ($in['customer_contact'] ?? '')),
    ];
    $errors = [];
    if (!preg_match(RX_NAME, $d['name']))       $errors[] = 'Enter your full name (letters only, 2–100 characters).';
    if (!preg_match(RX_EMAIL, $d['email']) || strlen($d['email']) > 100) $errors[] = 'Enter a valid email address.';
    elseif (customer_model()->email_exists($d['email'], $exceptId)) $errors[] = 'An account with that email already exists.';
    if (!preg_match(RX_PLACE, $d['country']))   $errors[] = 'Enter a valid country.';
    if (!preg_match(RX_PLACE, $d['city']))      $errors[] = 'Enter a valid city or town.';
    if (!preg_match(RX_PHONE, $d['contact']))   $errors[] = 'Enter a Ghana phone number, e.g. 0244123456 or +233244123456.';

    if ($withPassword) {
        $d['password'] = (string) ($in['password'] ?? '');
        if (!preg_match(RX_PASSWORD, $d['password'])) $errors[] = 'Password must be at least 8 characters with upper and lower case letters, a number and a symbol.';
        elseif ($d['password'] !== (string) ($in['confirm_password'] ?? '')) $errors[] = 'Passwords do not match.';
    }
    return [$d, $errors];
}

function register_customer_ctr(array $d, ?string $image = null): int
{
    return customer_model()->register($d['name'], $d['email'], $d['password'], $d['country'], $d['city'], $d['contact'], $image);
}

function login_customer_ctr(string $email, string $password): ?array
{
    return customer_model()->login(trim($email), $password);
}

function get_customer_ctr(int $id): ?array
{
    return customer_model()->get_customer($id);
}

function edit_customer_ctr(int $id, array $d, ?string $image): bool
{
    return customer_model()->edit($id, $d['name'], $d['email'], $d['country'], $d['city'], $d['contact'], $image);
}

function verify_customer_password_ctr(int $id, string $password): bool
{
    return customer_model()->verify_password($id, $password);
}

function password_is_strong(string $password): bool
{
    return (bool) preg_match(RX_PASSWORD, $password);
}

function change_password_ctr(int $id, string $newPassword): bool
{
    return customer_model()->change_password($id, $newPassword);
}

function delete_customer_ctr(int $id): bool
{
    return customer_model()->delete($id);
}

function count_customers_ctr(): int
{
    return customer_model()->count_customers();
}

function ensure_session_customer_ctr(): void
{
    static $checked = false;
    if ($checked || !is_logged_in()) return;
    $checked = true;
    if (get_customer_ctr((int) current_customer_id()) === null) {
        unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email'], $_SESSION['user_role']);
        session_regenerate_id(true);
    }
}

function start_customer_session(array $customer): void
{
    session_regenerate_id(true);
    $_SESSION['customer_id']    = (int) $customer['customer_id'];
    $_SESSION['customer_name']  = $customer['customer_name'];
    $_SESSION['customer_email'] = $customer['customer_email'];
    $_SESSION['user_role']      = (int) $customer['user_role'];
}
