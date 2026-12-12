<?php
// AI declaration: see controllers/ServiceController.php (after-sales).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ServiceController.php';

require_admin();
require_post_with_csrf('views/admin/service.php');

$ok = set_warranty_status_ctr((int) ($_POST['warranty_id'] ?? 0), (string) ($_POST['status'] ?? ''));
flash($ok ? 'success' : 'error', $ok ? 'Warranty updated.' : 'Invalid warranty status.');
redirect('views/admin/service.php');
