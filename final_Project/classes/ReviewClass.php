<?php
require_once __DIR__ . '/../core/db_class.php';

/** Product ratings and reviews. */
class ReviewClass extends db_class
{
    /** "Verified purchase" = the reviewer has a non-cancelled order containing the product. */
    private const VERIFIED = "EXISTS (SELECT 1 FROM orderdetails d JOIN orders o ON o.order_id = d.order_id
                                      WHERE d.product_id = r.product_id AND o.customer_id = r.customer_id
                                        AND o.order_status <> 'Cancelled') AS verified";

    public function get_product_reviews(int $productId): array
    {
        return $this->fetch_all(
            'SELECT r.*, c.customer_name, c.customer_city, ' . self::VERIFIED . '
             FROM reviews r JOIN customer c ON c.customer_id = r.customer_id
             WHERE r.product_id = ? ORDER BY r.created_at DESC, r.review_id DESC',
            [$productId]
        );
    }

    /** Count of reviews per star, 5 → 1. */
    public function breakdown(int $productId): array
    {
        $rows = $this->fetch_all('SELECT rating, COUNT(*) n FROM reviews WHERE product_id = ? GROUP BY rating', [$productId]);
        $out = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($rows as $r) $out[(int) $r['rating']] = (int) $r['n'];
        return $out;
    }

    public function get_customer_review(int $productId, int $customerId): ?array
    {
        return $this->fetch_one('SELECT * FROM reviews WHERE product_id = ? AND customer_id = ?', [$productId, $customerId]);
    }

    /** One review per customer per product; saving again edits it. */
    public function save_review(int $productId, int $customerId, int $rating, string $title, string $body): void
    {
        $this->execute(
            'INSERT INTO reviews (product_id, customer_id, rating, review_title, review_body) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), review_title = VALUES(review_title),
                                     review_body = VALUES(review_body), created_at = CURRENT_TIMESTAMP',
            [$productId, $customerId, $rating, $title, $body]
        );
    }

    public function get_review(int $reviewId): ?array
    {
        return $this->fetch_one('SELECT * FROM reviews WHERE review_id = ?', [$reviewId]);
    }

    public function delete_review(int $reviewId): bool
    {
        return $this->execute('DELETE FROM reviews WHERE review_id = ?', [$reviewId]) > 0;
    }

    /** Admin list, newest first, optionally only low ratings. */
    public function get_all_reviews(int $maxRating = 5, int $limit = 200): array
    {
        return $this->fetch_all(
            'SELECT r.*, c.customer_name, c.customer_email, p.product_title, ' . self::VERIFIED . '
             FROM reviews r
             JOIN customer c ON c.customer_id = r.customer_id
             JOIN products p ON p.product_id = r.product_id
             WHERE r.rating <= ? ORDER BY r.created_at DESC, r.review_id DESC LIMIT ?',
            [$maxRating, $limit]
        );
    }

    public function summary(): array
    {
        return $this->fetch_one('SELECT COUNT(*) AS total, COALESCE(ROUND(AVG(rating), 2), 0) AS average,
                                        COALESCE(SUM(rating <= 2), 0) AS low FROM reviews')
            ?? ['total' => 0, 'average' => 0, 'low' => 0];
    }
}
