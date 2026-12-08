<?php
/** Cart controller — always scopes the cart to the current customer or guest key. */
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/ProductController.php';

function cart_model(): CartClass
{
    static $m = null;
    return $m ??= new CartClass();
}

/** [customerId|null, guestKey] for the current visitor. */
function cart_owner(): array
{
    return [current_customer_id(), guest_key()];
}

/** Add to cart respecting stock. Returns [ok, message]. */
function add_to_cart_ctr(int $productId, int $qty): array
{
    $product = get_product_ctr($productId);
    if (!$product) return [false, 'That product is no longer available.'];
    if ($product['product_stock'] < 1) return [false, 'Sorry, that product is out of stock.'];

    [$cid, $gk] = cart_owner();
    $existing = cart_model()->get_item($productId, $cid, $gk);
    $already  = $existing ? (int) $existing['qty'] : 0;
    $qty      = max(1, $qty);
    if ($already + $qty > (int) $product['product_stock']) {
        $qty = (int) $product['product_stock'] - $already;
        if ($qty < 1) return [false, 'You already have all available stock of this item in your cart.'];
        cart_model()->add($productId, $qty, $cid, $gk);
        return [true, 'Only ' . $product['product_stock'] . ' in stock — your cart has been updated to the maximum.'];
    }
    cart_model()->add($productId, $qty, $cid, $gk);
    return [true, '“' . $product['product_title'] . '” added to your cart.'];
}

/** Update quantity (0 removes). Returns [ok, message]. */
function update_cart_qty_ctr(int $productId, int $qty): array
{
    [$cid, $gk] = cart_owner();
    if ($qty <= 0) {
        cart_model()->remove($productId, $cid, $gk);
        return [true, 'Item removed from your cart.'];
    }
    $product = get_product_ctr($productId);
    if (!$product) return [false, 'Product not found.'];
    $msg = 'Cart updated.';
    if ($qty > (int) $product['product_stock']) {
        $qty = (int) $product['product_stock'];
        $msg = 'Only ' . $qty . ' in stock — quantity adjusted.';
    }
    if ($qty < 1) {
        cart_model()->remove($productId, $cid, $gk);
        return [false, 'That item is now out of stock and was removed.'];
    }
    cart_model()->update_qty($productId, min($qty, 99), $cid, $gk);
    return [true, $msg];
}

function remove_from_cart_ctr(int $productId): void
{
    [$cid, $gk] = cart_owner();
    cart_model()->remove($productId, $cid, $gk);
}

function get_cart_ctr(): array
{
    [$cid, $gk] = cart_owner();
    return cart_model()->get_cart($cid, $gk);
}

function cart_count_ctr(): int
{
    [$cid, $gk] = cart_owner();
    return cart_model()->count_items($cid, $gk);
}

/** Totals for the current cart: subtotal, delivery, total, count. */
function cart_totals_ctr(): array
{
    [$cid, $gk] = cart_owner();
    $subtotal = cart_model()->subtotal($cid, $gk);
    $delivery = delivery_fee($subtotal);
    return [
        'subtotal' => $subtotal,
        'delivery' => $delivery,
        'total'    => $subtotal + $delivery,
        'count'    => cart_model()->count_items($cid, $gk),
    ];
}

function empty_cart_ctr(): void
{
    [$cid, $gk] = cart_owner();
    cart_model()->empty_cart($cid, $gk);
}

function merge_guest_cart_ctr(int $customerId): void
{
    cart_model()->merge_guest_cart(guest_key(), $customerId);
}
