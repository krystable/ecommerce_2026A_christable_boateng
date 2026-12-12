<?php
// AI declaration: see core/core.php (core setup, database connection and security helpers).
// Optional git-ignored overrides: Paystack keys and server database settings.
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (!defined('SERVER'))   define('SERVER',   getenv('DB_HOST') ?: 'localhost');
if (!defined('USERNAME')) define('USERNAME', getenv('DB_USER') ?: 'root');
if (!defined('PASSWD'))   define('PASSWD',   getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
if (!defined('DATABASE')) define('DATABASE', getenv('DB_NAME') ?: 'hisense_shoppn');
if (!defined('DB_PORT'))  define('DB_PORT',  getenv('DB_PORT') ?: '3306');

if (!defined('PAYSTACK_PUBLIC_KEY')) define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY') ?: '');
if (!defined('PAYSTACK_SECRET_KEY')) define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY') ?: '');
