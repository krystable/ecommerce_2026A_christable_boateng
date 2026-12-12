<?php
// AI declaration: see controllers/ReviewController.php (reviews, wishlist and compare).
require_once __DIR__ . '/../core/db_class.php';

class WishlistClass extends db_class
{
    public function get_ids(int $customerId): array
    {
        $rows = $this->fetch_all('SELECT product_id FROM wishlist WHERE customer_id = ? ORDER BY added_at DESC', [$customerId]);
        return array_map('intval', array_column($rows, 'product_id'));
    }

    public function has(int $customerId, int $productId): bool
    {
        return $this->fetch_one('SELECT 1 FROM wishlist WHERE customer_id = ? AND product_id = ?', [$customerId, $productId]) !== null;
    }

    public function add(int $customerId, int $productId): void
    {
        $this->execute('INSERT IGNORE INTO wishlist (customer_id, product_id) VALUES (?, ?)', [$customerId, $productId]);
    }

    public function remove(int $customerId, int $productId): void
    {
        $this->execute('DELETE FROM wishlist WHERE customer_id = ? AND product_id = ?', [$customerId, $productId]);
    }
}
