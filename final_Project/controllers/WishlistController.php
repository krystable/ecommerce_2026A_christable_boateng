<?php
/** Wishlist controller. Lists are per logged-in customer. */
require_once __DIR__ . '/../classes/WishlistClass.php';
require_once __DIR__ . '/ProductController.php';

function wishlist_model(): WishlistClass
{
    static $m = null;
    return $m ??= new WishlistClass();
}

/** Product ids on the current customer's wishlist (cached per request). */
function wishlist_ids_ctr(): array
{
    static $ids = null;
    if (!is_logged_in()) return [];
    return $ids ??= wishlist_model()->get_ids((int) current_customer_id());
}

function in_wishlist(int $productId): bool { return in_array($productId, wishlist_ids_ctr(), true); }

function get_wishlist_products_ctr(int $customerId): array
{
    return product_model()->get_products_by_ids(wishlist_model()->get_ids($customerId));
}

/** Add or remove. Returns [saved(bool), message]. */
function toggle_wishlist_ctr(int $customerId, int $productId, ?bool $want = null): array
{
    $product = get_product_ctr($productId);
    if (!$product) return [false, 'That product is no longer available.'];
    $has = wishlist_model()->has($customerId, $productId);
    $want ??= !$has;
    if ($want) {
        wishlist_model()->add($customerId, $productId);
        return [true, '“' . $product['product_title'] . '” saved to your wishlist.'];
    }
    wishlist_model()->remove($customerId, $productId);
    return [false, 'Removed from your wishlist.'];
}

function wishlist_count_ctr(): int { return count(wishlist_ids_ctr()); }
