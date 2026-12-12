<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TradeController.php';

require_admin();
require_post_with_csrf('views/admin/trade.php');

$status = (string) ($_POST['status'] ?? '');
$ok = review_trade_account_ctr((int) ($_POST['trade_id'] ?? 0), $status, (string) ($_POST['admin_note'] ?? ''));
flash($ok ? 'success' : 'error', $ok ? "Trade account marked {$status}." : 'Could not update that account.');
redirect('views/admin/trade.php');
