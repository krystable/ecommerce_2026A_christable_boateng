<?php
// AI declaration: see controllers/ServiceController.php (after-sales).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ServiceController.php';

require_admin();
require_post_with_csrf('views/admin/service.php');

$err = update_installation_ctr((int) ($_POST['install_id'] ?? 0), (string) ($_POST['status'] ?? ''), (string) ($_POST['scheduled_for'] ?? ''));
flash($err ? 'error' : 'success', $err ?? 'Installation updated.');
header('Location: ' . url('views/admin/service.php') . '#installations');
exit;
