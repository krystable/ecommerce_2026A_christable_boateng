<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_admin();
require_post_with_csrf('views/admin/orders.php');

$id     = (int) ($_POST['order_id'] ?? 0);
$status = (string) ($_POST['order_status'] ?? '');

if (update_order_status_ctr($id, $status)) {
    flash('success', "Order #{$id} marked as {$status}.");
} else {
    flash('error', 'Invalid order status.');
}
redirect('views/admin/orders.php');
