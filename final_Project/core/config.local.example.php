<?php
/**
 * Copy this file to core/config.local.php on the server and fill it in.
 * config.local.php is git-ignored, so passwords and API keys never reach GitHub.
 * Anything left out falls back to environment variables, then to XAMPP defaults.
 */
define('SERVER',   'localhost');
define('USERNAME', 'your_db_user');
define('PASSWD',   'your_db_password');
define('DATABASE', 'hisense_shoppn');
define('DB_PORT',  '3306');

// Paystack keys: https://dashboard.paystack.com/#/settings/developers
// Test keys (pk_test_ / sk_test_) take test Mobile Money and card payments; no real money moves.
define('PAYSTACK_PUBLIC_KEY', 'pk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
define('PAYSTACK_SECRET_KEY', 'sk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
