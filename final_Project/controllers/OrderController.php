<?php
/** Order controller — turns a paid cart into an order, payment and stock update. */
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/CartController.php';
require_once __DIR__ . '/TradeController.php';

/** Cash on delivery: own riders in these regions, up to this order value. */
const COD_REGIONS = ['Greater Accra', 'Ashanti'];
const COD_MAX     = 10000.00;

function order_model(): OrderClass
{
    static $m = null;
    return $m ??= new OrderClass();
}

function order_statuses(): array { return OrderClass::STATUSES; }

/** Validate delivery details from the checkout form. Returns [data, errors]. */
function validate_shipping_input(array $in): array
{
    $d = [
        'name'    => trim((string) ($in['shipping_name'] ?? '')),
        'phone'   => preg_replace('/[\s-]/', '', (string) ($in['shipping_phone'] ?? '')),
        'address' => trim((string) ($in['shipping_address'] ?? '')),
        'city'    => trim((string) ($in['shipping_city'] ?? '')),
        'region'  => trim((string) ($in['shipping_region'] ?? '')),
    ];
    $errors = [];
    if (!preg_match('/^[A-Za-zÀ-ÿ\' .-]{2,100}$/u', $d['name']))     $errors[] = 'Enter the recipient’s full name.';
    if (!preg_match('/^(\+233|0)[235][0-9]{8}$/', $d['phone']))      $errors[] = 'Enter a valid Ghana phone number for the delivery rider.';
    if (mb_strlen($d['address']) < 5 || mb_strlen($d['address']) > 255) $errors[] = 'Enter a delivery address or GhanaPost GPS code (5–255 characters).';
    if (!preg_match('/^[A-Za-zÀ-ÿ\' .-]{2,60}$/u', $d['city']))      $errors[] = 'Enter a valid city or town.';
    if (!in_array($d['region'], ghana_regions(), true))               $errors[] = 'Choose a region.';
    return [$d, $errors];
}

function ghana_regions(): array
{
    return ['Greater Accra', 'Ashanti', 'Central', 'Eastern', 'Western', 'Western North', 'Volta', 'Oti',
            'Northern', 'Savannah', 'North East', 'Upper East', 'Upper West', 'Bono', 'Bono East', 'Ahafo'];
}

/**
 * What is being checked out: the cart, or a priced trade quote the customer
 * chose to order. Returns ['items' => [...], 'totals' => [...], 'quote' => ?array].
 * Items share the cart's shape: product_id, product_title, product_image, qty,
 * product_price (unit), line_total, product_stock.
 */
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
            $delivery = delivery_fee($subtotal);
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

/** Why cash on delivery is not available, or null when it is. */
function cod_unavailable_reason(array $totals, array $shipping): ?string
{
    if (!in_array($shipping['region'] ?? '', COD_REGIONS, true)) return 'Cash on delivery is available in ' . implode(' and ', COD_REGIONS) . ' only.';
    if ($totals['total'] > COD_MAX) return 'Cash on delivery is available for orders up to ' . money(COD_MAX) . '.';
    return null;
}

/**
 * Create the order from the checkout basket.
 * Online payments: $paidAmount must equal the total and the reference must be new.
 * Cash on delivery: $paidAmount is null; the order starts as "Confirmed" and the
 * payment is recorded when the admin marks it Delivered.
 * Runs in a transaction: order + details + payment + stock reduction + empty cart / close quote.
 * Returns the new order id. Throws RuntimeException with a user-safe message.
 */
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
        if (!$cod) $om->record_payment($customerId, $orderId, $paidAmount, $method, $reference, CURRENCY);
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
/** Change status; delivering a cash-on-delivery order records the cash payment. */
function update_order_status_ctr(int $id, string $status): bool
{
    if (!order_model()->update_status($id, $status)) return false;
    $o = order_model()->get_order($id);
    if ($o && $status === 'Delivered' && $o['payment_type'] === 'Cash on delivery' && !order_model()->has_payment($id)) {
        order_model()->record_payment((int) $o['customer_id'], $id, (float) $o['order_amount'], 'Cash on delivery', 'COD-' . $o['invoice_no'], CURRENCY);
    }
    return true;
}

function get_order_status_log_ctr(int $orderId): array { return order_model()->get_status_log($orderId); }

/** The tracking steps for an order and how far it has got: [steps, reachedIndex, cancelled]. */
function order_tracking(array $order): array
{
    $first = $order['payment_type'] === 'Cash on delivery' ? 'Confirmed' : 'Paid';
    $steps = [$first, 'Processing', 'Out for delivery', 'Delivered'];
    $cancelled = $order['order_status'] === 'Cancelled';
    $reached = array_search($order['order_status'], $steps, true);
    return [$steps, $reached === false ? 0 : $reached, $cancelled];
}
function sales_summary_ctr(): array                                   { return order_model()->sales_summary(); }

/* --------------------------- Paystack API --------------------------- */
function paystack_enabled(): bool
{
    return PAYSTACK_PUBLIC_KEY !== '' && PAYSTACK_SECRET_KEY !== '';
}

/**
 * Email sent to Paystack with the payment. Paystack refuses reserved
 * test domains (.test, .local, ...), which the seeded demo accounts use,
 * so those get a placeholder on example.com (also reserved, never delivered).
 */
function paystack_email(string $email): string
{
    if (preg_match('/\.(test|local|localhost|invalid|example)$/i', $email)) {
        return 'demo+' . substr(hash('sha256', strtolower($email)), 0, 10) . '@example.com';
    }
    return $email;
}

/**
 * Verify a Paystack transaction server-side.
 * Returns ['ok'=>bool, 'amount'=>float(GHS), 'channel'=>string, 'message'=>string].
 */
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
    $ok = ($res['status'] ?? false) === true && ($data['status'] ?? '') === 'success' && ($data['currency'] ?? '') === CURRENCY;
    return [
        'ok'      => $ok,
        'amount'  => isset($data['amount']) ? $data['amount'] / 100 : 0,
        'channel' => (string) ($data['channel'] ?? 'paystack'),
        'message' => (string) ($data['gateway_response'] ?? $res['message'] ?? 'Payment not successful.'),
    ];
}
