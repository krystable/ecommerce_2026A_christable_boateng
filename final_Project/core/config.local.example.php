<?php
/**
 * Copy this file to core/config.local.php (git-ignored) and fill in your values.
 * Leave out any line you don't need: db_cred.php falls back to environment
 * variables, then to the XAMPP defaults.
 */
define('SERVER',   'localhost');
define('USERNAME', 'your_db_user');
define('PASSWD',   'your_db_password');
define('DATABASE', 'hisense_shoppn');
define('DB_PORT',  '3306');

// Paystack keys: https://dashboard.paystack.com/#/settings/developers
define('PAYSTACK_PUBLIC_KEY', 'pk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
define('PAYSTACK_SECRET_KEY', 'sk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
