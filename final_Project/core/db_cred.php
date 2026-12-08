<?php
/**
 * Database + payment gateway credentials.
 * Values can be overridden with environment variables so the same code
 * runs locally (XAMPP) and on a hosted server. On a host without environment
 * variables, put the values in core/config.local.php (git-ignored; see
 * core/config.local.example.php).
 */
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (!defined('SERVER'))   define('SERVER',   getenv('DB_HOST') ?: 'localhost');
if (!defined('USERNAME')) define('USERNAME', getenv('DB_USER') ?: 'root');
if (!defined('PASSWD'))   define('PASSWD',   getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
if (!defined('DATABASE')) define('DATABASE', getenv('DB_NAME') ?: 'hisense_shoppn');
if (!defined('DB_PORT'))  define('DB_PORT',  getenv('DB_PORT') ?: '3306');

/*
 * Paystack (Ghana — supports GHS cards and Mobile Money).
 * Put your TEST keys from https://dashboard.paystack.com/#/settings/developers here.
 * If both are left empty, the store runs a built-in simulated gateway so the
 * full checkout flow can still be demonstrated offline.
 */
if (!defined('PAYSTACK_PUBLIC_KEY')) define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY') ?: '');
if (!defined('PAYSTACK_SECRET_KEY')) define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY') ?: '');
