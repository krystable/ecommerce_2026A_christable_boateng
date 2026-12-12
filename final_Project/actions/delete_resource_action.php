<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TradeController.php';

require_admin();
require_post_with_csrf('views/admin/resources.php');

$ok = delete_resource_ctr((int) ($_POST['resource_id'] ?? 0));
flash($ok ? 'success' : 'error', $ok ? 'File deleted.' : 'File not found.');
redirect('views/admin/resources.php');
