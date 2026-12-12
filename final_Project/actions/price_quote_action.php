<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TradeController.php';

require_admin();
require_post_with_csrf('views/admin/quotes.php');

$id = (int) ($_POST['quote_id'] ?? 0);
if (($_POST['op'] ?? '') === 'decline') {
    $ok = decline_quote_ctr($id, (string) ($_POST['admin_note'] ?? ''));
    flash($ok ? 'success' : 'error', $ok ? 'Quote declined.' : 'That quote can no longer be declined.');
    redirect('views/admin/quotes.php');
}

$errors = price_quote_ctr($id, (array) ($_POST['price'] ?? []), (string) ($_POST['valid_until'] ?? ''), (string) ($_POST['admin_note'] ?? ''));
if ($errors) {
    keep_old_input($_POST);
    foreach ($errors as $e) flash('error', $e);
    redirect('views/admin/quotes.php', ['id' => $id]);
}
clear_old_input();
flash('success', 'Quote sent. The customer can now order at these prices.');
redirect('views/admin/quotes.php');
