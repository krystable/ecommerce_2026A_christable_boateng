<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Cart model. A cart belongs either to a logged-in customer (c_id) or to a
 * guest browser key stored in `ip_add` (c_id NULL).
 */
class CartClass extends db_class
{
    /** WHERE fragment + params identifying the owner of a cart. */
    private function owner(?int $customerId, string $guestKey): array
    {
        return $customerId
            ? ['c_id = ?', [$customerId]]
            : ['c_id IS NULL AND ip_add = ?', [$guestKey]];
    }

    public function get_item(int $productId, ?int $customerId, string $guestKey): ?array
    {
        [$w, $p] = $this->owner($customerId, $guestKey);
        return $this->fetch_one("SELECT * FROM cart WHERE p_id = ? AND $w", array_merge([$productId], $p));
    }

    public function add(int $productId, int $qty, ?int $customerId, string $guestKey): void
    {
        $existing = $this->get_item($productId, $customerId, $guestKey);
        if ($existing) {
            $this->execute('UPDATE cart SET qty = qty + ? WHERE cart_id = ?', [$qty, $existing['cart_id']]);
        } else {
            $this->execute('INSERT INTO cart (p_id, ip_add, c_id, qty) VALUES (?, ?, ?, ?)', [$productId, $guestKey, $customerId, $qty]);
        }
    }

    public function update_qty(int $productId, int $qty, ?int $customerId, string $guestKey): void
    {
        [$w, $p] = $this->owner($customerId, $guestKey);
        $this->execute("UPDATE cart SET qty = ? WHERE p_id = ? AND $w", array_merge([$qty, $productId], $p));
    }

    public function remove(int $productId, ?int $customerId, string $guestKey): void
    {
        [$w, $p] = $this->owner($customerId, $guestKey);
        $this->execute("DELETE FROM cart WHERE p_id = ? AND $w", array_merge([$productId], $p));
    }

    public function empty_cart(?int $customerId, string $guestKey): void
    {
        [$w, $p] = $this->owner($customerId, $guestKey);
        $this->execute("DELETE FROM cart WHERE $w", $p);
    }

    public function get_cart(?int $customerId, string $guestKey): array
    {
        [$w, $p] = $this->owner($customerId, $guestKey);
        return $this->fetch_all(
            "SELECT cart.cart_id, cart.qty, p.product_id, p.product_title, pp.sale_price AS product_price, p.product_image, p.product_stock,
                    b.brand_name, (cart.qty * pp.sale_price) AS line_total,
                    IF(pp.sale_price < pp.list_price, pp.list_price, NULL) AS product_old_price
             FROM cart
             JOIN products p ON p.product_id = cart.p_id
             JOIN product_prices pp ON pp.product_id = p.product_id
             JOIN brands b ON b.brand_id = p.product_brand
             WHERE $w ORDER BY cart.cart_id",
            $p
        );
    }

    public function count_items(?int $customerId, string $guestKey): int
    {
        [$w, $p] = $this->owner($customerId, $guestKey);
        return (int) ($this->fetch_one("SELECT COALESCE(SUM(qty),0) n FROM cart WHERE $w", $p)['n'] ?? 0);
    }

    public function subtotal(?int $customerId, string $guestKey): float
    {
        [$w, $p] = $this->owner($customerId, $guestKey);
        $row = $this->fetch_one(
            "SELECT COALESCE(SUM(cart.qty * pp.sale_price),0) t FROM cart JOIN product_prices pp ON pp.product_id = cart.p_id WHERE $w",
            $p
        );
        return (float) $row['t'];
    }

    /** After login, move the guest's cart into the customer's cart (merging quantities). */
    public function merge_guest_cart(string $guestKey, int $customerId): void
    {
        $guestItems = $this->fetch_all('SELECT p_id, qty FROM cart WHERE c_id IS NULL AND ip_add = ?', [$guestKey]);
        foreach ($guestItems as $item) {
            $this->add((int) $item['p_id'], (int) $item['qty'], $customerId, $guestKey);
        }
        $this->execute('DELETE FROM cart WHERE c_id IS NULL AND ip_add = ?', [$guestKey]);
    }
}
