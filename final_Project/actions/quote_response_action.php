<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TradeController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_trade();
require_post_with_csrf('views/trade/quotes.php');

$cid = (int) current_customer_id();
$id  = (int) ($_POST['quote_id'] ?? 0);

if (($_POST['op'] ?? '') === 'withdraw') {
    $ok = withdraw_quote_ctr($id, $cid);
    flash($ok ? 'success' : 'error', $ok ? 'Quote withdrawn.' : 'That quote can no longer be withdrawn.');
    redirect('views/trade/quote.php', ['id' => $id]);
}

try {
    payable_quote_ctr($id, $cid);
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
    redirect('views/trade/quote.php', ['id' => $id]);
}
$_SESSION['checkout_quote'] = $id;
unset($_SESSION['pay_ref']);
redirect('views/checkout.php');
