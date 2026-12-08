<?php
/**
 * Completes payment and creates the order.
 *  - Paystack mode:   GET ?reference=... from the Paystack popup callback; verified server-side.
 *  - Simulated mode:  POST from views/payment.php test gateway (when no Paystack keys are set).
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_login();

$shipping = $_SESSION['shipping'] ?? null;
if (!$shipping) {
    flash('error', 'Please confirm your delivery details first.');
    redirect('views/checkout.php');
}

$customerId = (int) current_customer_id();

function payment_failed(string $reason): never
{
    $_SESSION['payment_error'] = $reason;
    redirect('views/payment_failed.php');
}

if (paystack_enabled()) {
    $reference = (string) ($_GET['reference'] ?? '');
    if ($reference === '' || !hash_equals((string) ($_SESSION['pay_ref'] ?? ''), $reference)) {
        payment_failed('We could not match this payment to your checkout session.');
    }
    $result = paystack_verify($reference);
    if (!$result['ok']) {
        payment_failed('Payment was not completed: ' . $result['message']);
    }
    $method = $result['channel'] === 'mobile_money' ? 'Mobile Money' : ucfirst($result['channel']);
    $amount = (float) $result['amount'];
} else {
    require_post_with_csrf('views/payment.php');
    $methods = ['mtn' => 'MTN MoMo', 'telecel' => 'Telecel Cash', 'at' => 'AT Money', 'card' => 'Card'];
    $methodKey = (string) ($_POST['method'] ?? '');
    if (!isset($methods[$methodKey])) {
        flash('error', 'Choose a payment method.');
        redirect('views/payment.php');
    }
    if ($methodKey !== 'card' && !preg_match('/^(\+233|0)[235][0-9]{8}$/', preg_replace('/\s/', '', (string) ($_POST['momo_number'] ?? '')))) {
        flash('error', 'Enter a valid mobile money number.');
        redirect('views/payment.php');
    }
    if (($_POST['outcome'] ?? '') !== 'approve') {
        payment_failed('The test payment was declined.');
    }
    $method    = $methods[$methodKey] . ' (test)';
    $reference = 'SIM-' . strtoupper(bin2hex(random_bytes(6)));
    $amount    = checkout_basket_ctr()['totals']['total'];
}

try {
    $orderId = create_order_ctr($customerId, $shipping, $method, $reference, $amount);
} catch (RuntimeException $e) {
    log_error('Order creation failed', ['ref' => $reference, 'msg' => $e->getMessage()]);
    payment_failed($e->getMessage());
}

unset($_SESSION['shipping'], $_SESSION['pay_ref']);
redirect('views/payment_success.php', ['order' => $orderId]);
