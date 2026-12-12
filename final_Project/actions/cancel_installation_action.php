<?php
// AI declaration: see controllers/ServiceController.php (after-sales).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ServiceController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/account/service.php');

$ok = cancel_installation_ctr((int) ($_POST['install_id'] ?? 0), (int) current_customer_id());
flash($ok ? 'success' : 'error', $ok ? 'Installation booking cancelled.' : 'That booking can no longer be cancelled.');
header('Location: ' . url('views/account/service.php') . '#my-installations');
exit;
