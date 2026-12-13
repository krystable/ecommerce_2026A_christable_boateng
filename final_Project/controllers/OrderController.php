<?php
/*
 * AI declaration: Cart, checkout and payment
 *
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Cash on delivery rules (Greater Accra and Ashanti, up to GH₵ 10,000).
 * - Order status history used for the tracking timeline.
 * - Checking out from an accepted trade quote.
 * - Styling of the cart, checkout and payment pages.
 *
 * Independently developed:
 * - Cart for guests and members, merging the guest cart at login,
 *   stock checks and the AJAX updates in cart.js.
 * - Checkout form and delivery validation.
 * - Paystack integration with server-side verification
 *   (status, currency, amount and reused references).
 * - Creating the order, payment and stock update in one transaction.
 *
 * This declaration also covers:
 *   classes/CartClass.php, controllers/CartController.php,
 *   classes/OrderClass.php, actions/add_to_cart_action.php,
 *   actions/update_qty_action.php, actions/remove_from_cart_action.php,
 *   actions/checkout_action.php, actions/process_payment_action.php,
 *   js/cart.js, views/cart.php, views/checkout.php, views/payment.php,
 *   views/payment_failed.php, views/payment_success.php
 */
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/CartController.php';
require_once __DIR__ . '/TradeController.php';

const COD_REGIONS = ['Greater Accra', 'Ashanti'];
const COD_MAX     = 10000.00;

function order_model(): OrderClass
{
    static $m = null;
    return $m ??= new OrderClass();
}

function order_statuses(): array { return OrderClass::STATUSES; }

function validate_shipping_input(array $in): array
{
    if (fulfilment() === 'pickup') {
        $loc = (string) ($in['pickup_location'] ?? '');
        $d = [
            'method'  => 'pickup',
            'name'    => trim((string) ($in['shipping_name'] ?? '')),
            'phone'   => preg_replace('/[\s-]/', '', (string) ($in['shipping_phone'] ?? '')),
            'address' => $loc,
            'city'    => PICKUP_LOCATIONS[$loc]['city'] ?? '',
            'region'  => PICKUP_LOCATIONS[$loc]['region'] ?? '',
        ];
        $errors = [];
        if (!preg_match('/^(?=(?:[^\p{L}]*\p{L}){2})\p{L}[\p{L}\' .-]{1,99}$/u', $d['name'])) $errors[] = 'Enter the name of the person collecting the order.';
        if (!preg_match('/^(\+233|0)[235][0-9]{8}$/', $d['phone']))  $errors[] = 'Enter a valid Ghana phone number so we can tell you when it is ready.';
        if (!isset(PICKUP_LOCATIONS[$loc]))                         $errors[] = 'Choose the showroom you will collect from.';
        return [$d, $errors];
    }
    $d = [
        'method'  => 'delivery',
        'name'    => trim((string) ($in['shipping_name'] ?? '')),
        'phone'   => preg_replace('/[\s-]/', '', (string) ($in['shipping_phone'] ?? '')),
        'address' => trim((string) ($in['shipping_address'] ?? '')),
        'city'    => trim((string) ($in['shipping_city'] ?? '')),
        'region'  => trim((string) ($in['shipping_region'] ?? '')),
    ];
    $errors = [];
    if (!preg_match('/^(?=(?:[^\p{L}]*\p{L}){2})\p{L}[\p{L}\' .-]{1,99}$/u', $d['name']))     $errors[] = 'Enter the recipient’s full name.';
    if (!preg_match('/^(\+233|0)[235][0-9]{8}$/', $d['phone']))      $errors[] = 'Enter a valid Ghana phone number for the delivery rider.';
    if (mb_strlen($d['address']) < 5 || mb_strlen($d['address']) > 255 || !has_letters($d['address'], 3)) $errors[] = 'Enter a delivery address or GhanaPost GPS code (5–255 characters).';
    if (!preg_match('/^(?=(?:[^\p{L}]*\p{L}){2})\p{L}[\p{L}\' .-]{1,59}$/u', $d['city']))      $errors[] = 'Enter a valid city or town.';
    if (!in_array($d['region'], ghana_regions(), true))               $errors[] = 'Choose a region.';
    return [$d, $errors];
}

function ghana_regions(): array
{
    return ['Greater Accra', 'Ashanti', 'Central', 'Eastern', 'Western', 'Western North', 'Volta', 'Oti',
            'Northern', 'Savannah', 'North East', 'Upper East', 'Upper West', 'Bono', 'Bono East', 'Ahafo'];
}

function checkout_basket_ctr(): array
{
    $quoteId = (int) ($_SESSION['checkout_quote'] ?? 0);
    if ($quoteId && is_logged_in()) {
        try {
            [$quote, $qItems] = payable_quote_ctr($quoteId, (int) current_customer_id());
            $items = array_map(fn($i) => [
                'product_id' => $i['product_id'], 'product_title' => $i['product_title'], 'product_image' => $i['product_image'],
                'qty' => (int) $i['qty'], 'product_price' => (float) $i['quoted_price'],
                'line_total' => (int) $i['qty'] * (float) $i['quoted_price'], 'product_stock' => (int) $i['product_stock'],
                'brand_name' => $i['brand_name'], 'product_old_price' => null,
            ], $qItems);
            $subtotal = array_sum(array_column($items, 'line_total'));
            $delivery = shipping_fee($subtotal);
            return ['items' => $items, 'quote' => $quote, 'totals' => [
                'subtotal' => $subtotal, 'delivery' => $delivery, 'total' => $subtotal + $delivery,
                'count' => array_sum(array_column($items, 'qty')),
            ]];
        } catch (RuntimeException $e) {
            unset($_SESSION['checkout_quote']);
            flash('error', $e->getMessage());
        }
    }
    return ['items' => get_cart_ctr(), 'totals' => cart_totals_ctr(), 'quote' => null];
}

function cod_unavailable_reason(array $totals, array $shipping): ?string
{
    if (($shipping['method'] ?? 'delivery') === 'pickup') return null;
    if (!in_array($shipping['region'] ?? '', COD_REGIONS, true)) return 'Cash on delivery is available in ' . implode(' and ', COD_REGIONS) . ' only.';
    if ($totals['total'] > COD_MAX) return 'Cash on delivery is available for orders up to ' . money(COD_MAX) . '.';
    return null;
}

function create_order_ctr(int $customerId, array $shipping, string $method, string $reference, ?float $paidAmount): int
{
    $basket = checkout_basket_ctr();
    $items  = $basket['items'];
    $totals = $basket['totals'];
    $quote  = $basket['quote'];
    if (!$items) throw new RuntimeException('Your cart is empty.');

    $cod = $paidAmount === null;
    if ($cod) {
        if ($why = cod_unavailable_reason($totals, $shipping)) throw new RuntimeException($why);
    } else {
        if (abs($totals['total'] - $paidAmount) > 0.01) {
            throw new RuntimeException('The amount paid does not match your order total. No order was created — please contact support with reference ' . $reference . '.');
        }
        if (order_model()->reference_used($reference)) {
            throw new RuntimeException('This payment has already been used for an order.');
        }
    }

    $om = order_model();
    $om->begin();
    try {
        $invoice = 'HSG-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $orderId = $om->create_order($customerId, $invoice, $totals['total'], $totals['delivery'], $shipping,
                                     $cod ? 'Confirmed' : 'Paid', $cod ? 'Cash on delivery' : 'Online',
                                     $quote ? (int) $quote['quote_id'] : null);
        foreach ($items as $item) {
            if (!product_model()->reduce_stock((int) $item['product_id'], (int) $item['qty'])) {
                throw new RuntimeException('“' . $item['product_title'] . '” sold out while you were checking out.' . ($cod ? '' : ' Your payment reference is ' . $reference . ' — our team will refund you.'));
            }
            $om->add_order_detail($orderId, (int) $item['product_id'], (int) $item['qty'], (float) $item['product_price']);
        }
        if (!$cod) $om->record_payment($customerId, $orderId, $paidAmount, $method, $reference, APP_CURRENCY);
        if ($quote) {
            mark_quote_ordered_ctr((int) $quote['quote_id']);
        } else {
            empty_cart_ctr();
        }
        $om->commit();
        unset($_SESSION['checkout_quote']);
        return $orderId;
    } catch (Throwable $e) {
        $om->rollback();
        throw $e;
    }
}

function get_order_ctr(int $orderId, ?int $customerId = null): ?array { return order_model()->get_order($orderId, $customerId); }
function get_order_items_ctr(int $orderId): array                     { return order_model()->get_order_items($orderId); }
function get_customer_orders_ctr(int $customerId): array              { return order_model()->get_customer_orders($customerId); }
function get_all_orders_ctr(int $limit = 100): array                   { return order_model()->get_all_orders($limit); }
function sales_by_category_ctr(): array                               { return order_model()->sales_by_category(); }
function orders_by_status_ctr(): array                                { return order_model()->count_by_status(); }

function update_order_status_ctr(int $id, string $status): bool
{
    if (!order_model()->update_status($id, $status)) return false;
    $o = order_model()->get_order($id);
    if ($o && $status === 'Delivered' && $o['payment_type'] === 'Cash on delivery' && !order_model()->has_payment($id)) {
        order_model()->record_payment((int) $o['customer_id'], $id, (float) $o['order_amount'], 'Cash on delivery', 'COD-' . $o['invoice_no'], APP_CURRENCY);
    }
    return true;
}

function get_order_status_log_ctr(int $orderId): array { return order_model()->get_status_log($orderId); }

function is_pickup(array $order): bool
{
    return ($order['fulfilment'] ?? 'Delivery') === 'Pickup';
}

// Pickup orders use the same statuses; customers see them in pickup wording.
function order_status_label(string $status, array $order): string
{
    if (is_pickup($order)) {
        $status = ['Out for delivery' => 'Ready for pickup', 'Delivered' => 'Collected'][$status] ?? $status;
    }
    return $status === 'Paid' ? 'Paid & confirmed' : $status;
}

function order_tracking(array $order): array
{
    $first = $order['payment_type'] === 'Cash on delivery' ? 'Confirmed' : 'Paid';
    $steps = [$first, 'Processing', 'Out for delivery', 'Delivered'];
    $cancelled = $order['order_status'] === 'Cancelled';
    $reached = array_search($order['order_status'], $steps, true);
    return [$steps, $reached === false ? 0 : $reached, $cancelled];
}
function sales_summary_ctr(): array                                   { return order_model()->sales_summary(); }

function paystack_enabled(): bool
{
    return PAYSTACK_PUBLIC_KEY !== '' && PAYSTACK_SECRET_KEY !== '';
}

// Paystack rejects reserved test domains (.test, .local) used by the demo accounts.
function paystack_email(string $email): string
{
    if (preg_match('/\.(test|local|localhost|invalid|example)$/i', $email)) {
        return 'demo+' . substr(hash('sha256', strtolower($email)), 0, 10) . '@example.com';
    }
    return $email;
}

function paystack_verify(string $reference): array
{
    $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Cache-Control: no-cache'],
    ]);
    $body = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        log_error('Paystack verify failed', ['ref' => $reference, 'curl' => $err]);
        return ['ok' => false, 'amount' => 0, 'channel' => '', 'message' => 'Could not reach the payment provider.'];
    }
    $res = json_decode($body, true);
    $data = $res['data'] ?? [];
    $ok = ($res['status'] ?? false) === true && ($data['status'] ?? '') === 'success' && ($data['currency'] ?? '') === APP_CURRENCY;
    return [
        'ok'      => $ok,
        'amount'  => isset($data['amount']) ? $data['amount'] / 100 : 0,
        'channel' => (string) ($data['channel'] ?? 'paystack'),
        'message' => (string) ($data['gateway_response'] ?? $res['message'] ?? 'Payment not successful.'),
    ];
}
