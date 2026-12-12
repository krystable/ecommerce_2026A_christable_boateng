<?php
// AI use: about 60% me, 40% Claude.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TradeController.php';

require_admin();
require_post_with_csrf('views/admin/resources.php');

$err = add_resource_ctr($_POST);
if ($err) keep_old_input($_POST); else clear_old_input();
flash($err ? 'error' : 'success', $err ?? 'File uploaded. Shoppers and trade customers can now download it.');
redirect('views/admin/resources.php');
