<?php
// AI declaration: see controllers/TradeController.php (trade portal for dealers and corporate buyers).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TradeController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_trade();
require_post_with_csrf('views/trade/order.php');

$lines = bulk_lines_from((array) ($_POST['qty'] ?? []));
if (!$lines) {
    flash('error', 'Enter a quantity for at least one product.');
    redirect_back('views/trade/order.php');
}

if (($_POST['op'] ?? '') === 'quote') {
    try {
        $quoteId = request_quote_ctr((int) current_customer_id(), $lines, (string) ($_POST['note'] ?? ''));
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        redirect_back('views/trade/order.php');
    }
    flash('success', 'Quote requested. Our trade team usually replies within one working day.');
    redirect('views/trade/quote.php', ['id' => $quoteId]);
}

[$added, $problems] = bulk_add_to_cart_ctr($lines);
foreach ($problems as $p) flash('error', $p);
if ($added) flash('success', $added . ' product line' . ($added === 1 ? '' : 's') . ' added to your cart.');
redirect($added ? 'views/cart.php' : 'views/trade/order.php');
